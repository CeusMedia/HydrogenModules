<?php

/** @noinspection PhpUndefinedNamespaceInspection */
/** @noinspection PhpUndefinedClassInspection */

use CeusMedia\Mail\Address as MailAddress;
use CeusMedia\Mail\Mailbox\Upload as MailboxUpload;

class Job_Mail_Sent extends Job_Abstract
{
	const STRATEGY_BUILD		= 'build';
	const STRATEGY_RAW			= 'raw';

	protected Model_Mail $modelMail;

	protected Logic_Mail $logicMail;

	protected array $statusesHandledMails	= [
		Model_Mail::STATUS_SENT,																//  status: 2
		Model_Mail::STATUS_RECEIVED,															//  status: 3
		Model_Mail::STATUS_OPENED,																//  status: 4
		Model_Mail::STATUS_REPLIED,																//  status: 5
	];

	/**
	 *	Transfers sent mails from database table to IMAP folder.
	 *	Mails to be transferred can be filtered by minimum age and mail class(es).
	 *	Supports dry mode.
	 *
	 *	Parameters:
	 *		--age=PERIOD
	 *			- minimum age of mail to delete
	 *			- DateInterval period without starting P and without any time elements
	 *			- see: https://www.php.net/manual/en/dateinterval.construct.php
	 *			- example: 1Y (1 year), 2M (2 months), 3D (3 days)
	 *			- optional, default: 1Y
	 *		--class=CLASSNAME[,CLASSNAME]
	 *			- name of mail class to focus on
	 *			- without prefix 'Mail_'
	 *			- can be several, separated by comma
	 *			- example: Newsletter (for class Mail_Newsletter)
	 *			- example: Newsletter,Form_Manager_Filled
	 *			- default: empty, meaning all mail classes
	 *		--limit=NUMBER
	 *			- maximum number of mails to work on
	 *			- optional, default: 1000
	 *		--offset=NUMBER
	 *			- offset if using limit
	 *			- optional, default: 0
	 *
	 *	@access		public
	 *	@return		void
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 *	@throws		DateMalformedIntervalStringException
	 */
	public function pull(): void
	{
		$strategy	= strtolower( $this->parameters->get( '--strategy', self::STRATEGY_BUILD ) );

		$mailIds	= $this->pickMailIds();
		$nrMails	= count( $mailIds );
		if( $this->dryMode ){
			$this->out( 'DRY RUN - no changes will be made.' );
			$this->out( 'Would try to transfer '.$nrMails.' sent mails to IMAP mailbox folder.' );
			return;
		}

		if( 0 === $nrMails ){
			$this->out( 'No sent mails to transfer.' );
			return;
		}

		$logicSent	= Logic_Mail_Sent::getInstance( $this->env );
		try{
			$logicSent->checkFolder();															//  before touching any mail
		}
		catch( Throwable $t ){																	//  end regularly, otherwise job would stay locked
			$this->logError( $t->getMessage() );
			$this->out( 'ERROR: '.$t->getMessage().'. No mails have been transferred.' );
			imap_errors();																		//  otherwise PHP would report them as error on shutdown
			return;
		}
		$upload		= new MailboxUpload( $logicSent->getConnection(), $logicSent->getFolder(), MailboxUpload::FLAG_SEEN );

		//  no transaction: IMAP uploads cannot be rolled back, so each transferred mail is removed from database right away
		$nrMailsTransferred	= 0;

		/** @var int $nr */
		/** @var int|string $mailId */
		foreach( $mailIds as $nr => $mailId ){
			try{
				/** @var Entity_Mail $mail */
				$mail	= $this->modelMail->get( $mailId );
				imap_errors();																	//  clear error stack, otherwise an older error would let this upload seem to have failed
				$done	= match( $strategy ){
					'raw'		=> $this->copyMailFromRaw( $mail, $upload ),
					'build'		=> $this->copyMailByRebuild( $mail, $upload ),
					default		=> FALSE,
				};
				if( $done ){
					$this->logicMail->removeMail( $mailId );							//  remove original mail from database
					$nrMailsTransferred++;
				}
			}
			catch( Throwable $t ){																//  mail stays in database
				$this->logError( 'Mail #'.$mailId.': '.$t->getMessage() );
				if( !$logicSent->getConnection()->isOpen() ){
					$this->out( 'Connection to IMAP server has been lost. Aborted.' );
					break;
				}
			}
			$this->showProgress( $nr + 1, $nrMails );
		}
		imap_errors();																			//  otherwise PHP would report them as error on shutdown
		$this->out( 'Transferred '.$nrMailsTransferred.' sent mails from database to IMAP mailbox folder.' );
		if( $nrMailsTransferred < $nrMails )
			$this->out( 'Kept '.( $nrMails - $nrMailsTransferred ).' mails in database, which could not be transferred (see log).' );
	}

	//  --  PROTECTED  --  //

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->logicMail	= Logic_Mail::getInstance( $this->env );
		$this->modelMail	= new Model_Mail( $this->env );
		$fileCompat			= rtrim( $this->env->uri, '/' ).'/vendor/ceus-media/common/src/compat8.php';
		if( file_exists( $fileCompat ) )														//  not existing in newer versions of CeusMedia/Common
			require_once $fileCompat;															//  enable compatibility mode, needed to unserialize old mail objects
	}

	/**
	 *	Strategy: Use mail object from database and rebuild raw message for IMAP folder.
	 *	Extends raw message by TO and DATE headers.
	 *	Mails stored by CeusMedia/Mail v1 are converted in memory.
	 *	This is the currently working strategy.
	 *	@param		Entity_Mail			$mail
	 *	@param		MailboxUpload		$upload
	 *	@return		bool
	 */
	protected function copyMailByRebuild( Entity_Mail $mail, MailboxUpload $upload ): bool
	{
		$mail->objectSerial	= Logic_Mail_Compressor::decompressString( (string) $mail->object, $mail->compression );
		if( Logic_Mail_LegacyConverter::isLegacySerial( $mail->objectSerial ) )
			Logic_Mail_LegacyConverter::convert( $mail );
		else
			Logic_Mail_Compressor::decompressMailObject( $mail );
		$message	= $mail->objectInstance->mail;

		try{
			$recipient	= MailAddress::getInstance( $mail->receiverAddress );
			if( '' !== ( $mail->receiverName ?? '' ) )
				$recipient->setName( $mail->receiverName );
			$message->getHeaders()->setFieldPair( 'To', $recipient->get() );
		}
		catch( InvalidArgumentException ){														//  address accepted by older versions, only
			$message->getHeaders()->setFieldPair( 'To', trim( preg_replace( '/\s+/', ' ', $mail->receiverAddress ) ) );
		}
		$timestamp	= $mail->sentAt ?: ( $mail->attemptedAt ?: $mail->enqueuedAt );
		$message->getHeaders()->setFieldPair( 'Date', date( 'r', $timestamp ) );
		return $upload->storeMessage( $message );						//  upload mail message
	}

	/**
	 *	Strategy: Use raw message from database and send it.
	 *	Deprecation: This is incomplete. TO and DATE are missing. Do not use!
	 *	@param		Entity_Mail			$mail
	 *	@param		MailboxUpload		$upload
	 *	@return		bool
	 */
	protected function copyMailFromRaw( Entity_Mail $mail, MailboxUpload $upload ): bool
	{
		if( '' === trim( $mail->raw ?? '' ) )
			return FALSE;
		Logic_Mail_Compressor::decompressMailRaw( $mail );						//  ... but decompress it ...
		return $upload->storeRawMessage( $mail->rawInflated );			//  ... before upload to IMAP folder
	}

	/**
	 *	Applies given CLI parameters to pick a list of IDs of matching mail entities
	 *	@return		array<int|string>		List of IDs of found mail entities
	 *	@throws		DateInvalidOperationException
	 *	@throws		DateMalformedIntervalStringException
	 */
	protected function pickMailIds(): array
	{
		$threshold	= $this->getAgeThreshold( '--age', '1Y' );
		$class		= $this->parameters->get( '--class' );
		if( NULL !== $class ){
			$class	= preg_split( '/\s*,\s*/', $class );
			foreach( $class as $nr => $mailClassName )
				if( !preg_match( '/\\\/', $mailClassName ) )
					$class[$nr]	= 'Mail_'.$mailClassName;
		}
		$conditions	= [
			'status'		=> $this->statusesHandledMails,
			'enqueuedAt' 	=> '< '.$threshold->format( 'U' ),
		];
		if( NULL !== $class )
			$conditions['mailClass']	= $class;
		return $this->modelMail->getAll( $conditions, ['mailId' => 'ASC'], $this->getLimitsFromRequest(), ['mailId'] );
	}
}