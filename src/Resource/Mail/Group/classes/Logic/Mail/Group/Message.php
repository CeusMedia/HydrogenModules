<?php

use CeusMedia\HydrogenFramework\Logic;
use CeusMedia\Mail\Address as MailAddress;
use CeusMedia\Mail\Message as MailMessage;
use CeusMedia\Mail\Message\Header\Encoding as MailHeaderEncoding;
use CeusMedia\Mail\Message\Parser as MailMessageParser;
use CeusMedia\Mail\Transport\Result as MailTransportResult;
use CeusMedia\Mail\Transport\SMTP;

class Logic_Mail_Group_Message extends Logic
{
	protected Logic_Mail_Group $logicGroup;
	protected Model_Mail_Group_Member $modelMember;
	protected Model_Mail_Group_Message $modelMessage;

/*
	protected $modelGroup;
	protected $modelRole;
	protected $modelServer;
	protected $modelAction;
	protected $modelUser;
	protected $logicMail;*/
	protected array $transports		= [];

	/**
	 *	@param		int|string		$groupId
	 *	@param		string			$rawMail
	 *	@return		string
	 *	@throws		ReflectionException
	 */
	public function addFromRawMail( int|string $groupId, string $rawMail ): string
	{
		try{
			$parser		= new MailMessageParser();
			$message	= $parser->parse( $rawMail );
		}
		catch( Throwable $t ){																//  parse errors are permanent: mail will never be importable
			throw new DomainException( 'Mail is not parsable: '.$t->getMessage(), 0, $t );
		}
		$headers	= $message->getHeaders();
		if( NULL === $message->getSender() )
			throw new DomainException( 'Mail has no sender' );
		$group			= $this->logicGroup->checkGroupId( $groupId );
		$senderAddress	= $message->getSender()->getAddress();
		$isAcceptable	= Logic_Mail_Group::isValidAddress( $senderAddress )			//  no wildcards or operators in member lookup
			&& !$this->isAutomaticMail( $message, $group->address );						//  no bounces, auto replies or loops
		$member			= NULL;
		if( $isAcceptable )
			$member		= $this->modelMember->getByIndices( [
				'mailGroupId'	=> (int) $groupId,
				'address'		=> $senderAddress,
			] );
		$parentId	= 0;
		foreach( ['In-Reply-To', 'References'] as $headerName ){							//  direct parent first, else last of thread references
			if( !$headers->hasField( $headerName ) )
				continue;
			if( !preg_match_all( '/<[^<>\s]+>/', $headers->getField( $headerName )->getValue(), $matches ) )
				continue;
			$parentMessageId	= mb_substr( end( $matches[0] ), 0, 255 );
			if( NULL !== ( $foundId = $this->findImportedMessageId( $groupId, $parentMessageId ) ) ){
				$parentId	= (int) $foundId;
				break;
			}
		}
		$timestamp	= FALSE;
		if( $headers->hasField( 'Date' ) )
			$timestamp	= strtotime( $headers->getField( 'Date' )->getValue() );
		$messageId	= '<missing-'.md5( $rawMail ).'>';										//  stand-in for mails without message ID
		if( $headers->hasField( 'Message-ID' ) && '' !== trim( $headers->getField( 'Message-ID' )->getValue() ) )
			$messageId	= mb_substr( trim( $headers->getField( 'Message-ID' )->getValue() ), 0, 255 );	//  column is varchar(255)
		if( NULL !== ( $existingId = $this->findImportedMessageId( $groupId, $messageId ) ) )
			return $existingId;																//  imported before, but mail was not marked as read
		$data		= array(
			'mailGroupId'		=> $groupId,
			'mailGroupMemberId'	=> $member ? $member->mailGroupMemberId : 0,
			'status'			=> $isAcceptable ? Model_Mail_Group_Message::STATUS_NEW : Model_Mail_Group_Message::STATUS_REJECTED,
			'parentId'			=> $parentId,
			'messageId'			=> $messageId,
			'createdAt'			=> FALSE !== $timestamp ? $timestamp : time(),			//  missing or invalid date: use time of import
		);
		$compression	= "bzip2";
		if( $compression === "bzip2" ){
			$data['raw']		= 'BZIP2:'.bzcompress( $rawMail );
			$data['object']		= 'BZIP2:'.bzcompress( serialize( $message ) );
		}
		else if( $compression === "gzip" ){
			$data['raw']		= 'GZIP:'.gzdeflate( $rawMail );
			$data['object']		= 'GZIP:'.gzdeflate( serialize( $message ) );
		}
		return $this->modelMessage->add( $data, FALSE );
	}

	/**
	 *	@param		int|string		$messageId
	 *	@param		bool			$strict
	 *	@return		?object
	 */
	public function checkId( int|string $messageId, bool $strict = TRUE ): ?object
	{
		$message	= $this->modelMessage->get( $messageId );
		if( $message )
			return $message;
		if( $strict )
			throw new RangeException( 'Invalid message ID: '.$messageId );
		return NULL;
	}

	//  --  PUBLIC METHODS  --  //

	/**
	 *	@param		object|int|string	$messageOrMessageId		Message object or Message ID
	 *	@return		object				Mail message object
	 *	@throws		ReflectionException
	 */
	public function getMessageObject( object|int|string $messageOrMessageId ): object
	{
		if( is_int( $messageOrMessageId ) )
			$message	= $this->modelMessage->get( $messageOrMessageId );
		else if( is_object( $messageOrMessageId ) )
			$message	= $messageOrMessageId;
		else
			throw new InvalidArgumentException( 'No valid message object or ID given' );

		if( '' === ( $message->object ?? '' ) ){
			$parser		= new MailMessageParser();
			$rawMail	= $this->getMessageRawMail( $message );
			$object		= $parser->parse( $rawMail );

			$compression	= "bzip2";
			if( $compression === "bzip2" )
				$message->object	= 'BZIP2:'.bzcompress( serialize( $object ) );
			else if( $compression === "gzip" )
				$message->object	= 'GZIP:'.gzdeflate( serialize( $object ) );
			$this->modelMessage->edit( $message->mailGroupMessageId, ['object' => $message->object], FALSE );
			return $object;
		}

		$object	= explode( ":", $message->object, 2 );
		if( $object[0] === "BZIP2" )
			return unserialize( bzdecompress( $object[1] ) );
		else if( $object[0] === "GZIP" )
			return unserialize( gzinflate( $object[1] ) );
		return unserialize( $object[1] );
	}

	/**
	 *	@param		object|int|string		$messageOrMessageId
	 *	@return		string
	 */
	public function getMessageRawMail( object|int|string $messageOrMessageId ): string
	{
//		trigger_error( "Oh! I thought this method is not used anymore.", E_USER_ERROR );
		if( is_object( $messageOrMessageId ) )
			$message	= $messageOrMessageId;
		else if( is_int( $messageOrMessageId ) )
			$message	= $this->modelMessage->get( $messageOrMessageId );
		if( !isset( $message ) || !isset( $message->object ) )
			throw new InvalidArgumentException( 'Given message is invalid' );

		$raw	= explode( ":", $message->raw, 2 );
		if( $raw[0] === "BZIP2" )
			return bzdecompress( $raw[1] );
		if( $raw[0] === "GZIP" )
			return gzinflate( $raw[1] );
		return $raw[1];
	}

/*	public function handleNewMails( int|string $groupId = 0 ){
		trigger_error( "NOT YET IMPLEMENTED.", E_USER_NOTICE );
		$groupIds	= array_keys( $this->getGroups() );
		$groupIds	= $groupId > 0 ? [$groupId] : $groupIds;

		$results	= (object) [
			'mailsImported'	=> [],
			'errors'		=> [],
		];
		foreach( $groupIds as $groupId ){
			$indices	= [
				'groupId'	=> $groupId,
				'status'	=> Model_Mail_Group_Message::STATUS_NEW,
			];
			$orders		= ['createdAt' => 'ASC'];
			$messages	= $this->modelMessage->getAll( $indices, $orders );
			foreach( $messages as $message ){

			}
		}
	}*/

	/**
	 *	@param		int|string		$groupId
	 *	@param		bool			$dry
	 *	@return		object
	 *	@throws		ReflectionException
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function handleImportedGroupMessages( int|string $groupId,  bool $dry = FALSE ): object
	{
		$senderMemberStatusesToStall	= [
			Model_Mail_Group_Member::STATUS_REGISTERED,
			Model_Mail_Group_Member::STATUS_CONFIRMED,
		];
		$group		= $this->logicGroup->checkGroupId( $groupId );
//print( 'Group:'.PHP_EOL );
//print_m( $group );
		if( !$group )
			throw new InvalidArgumentException( 'Invalid group ID' );
		$results	= (object) [
			'rejected'		=> [],
			'stalled'		=> [],
			'forwarded'		=> [],
			'failed'		=> [],
		];
		$indices	= [
			'mailGroupId'		=> $groupId,
			'status'			=> Model_Mail_Group_Message::STATUS_NEW,
		];
		$orders		= ['createdAt' => 'ASC'];
		$messages	= $this->modelMessage->getAllByIndices( $indices, $orders );
		foreach( $messages as $message ){
			try{

				if( (int) $message->mailGroupMemberId ){
					$sender	= $this->logicGroup->getGroupMember( $message->mailGroupMemberId );
					if( !$sender ){																//  sender member has been removed meanwhile
						$results->rejected[]	= $message;
						if( !$dry )
							$this->rejectMessage( $message );
						continue;
					}
					if( !$this->logicGroup->isGroupMember( $groupId, $sender->mailGroupMemberId ) ){	//  sender is member of another group
						if( (int) $group->type !== Model_Mail_Group::TYPE_AUTOJOIN ){
							$results->rejected[]	= $message;
							if( !$dry )
								$this->rejectMessage( $message );
							continue;
						}
						if( !$dry ){																//  autojoin: add sender to this group, like for unknown senders below
							$this->logicGroup->autojoinMemberByMessage( $groupId, $message );
							$message	= $this->checkId( $message->mailGroupMessageId );
							$this->stallMessage( $message );									//  until sender has confirmed address
						}
						$results->stalled[]	= $message;
						continue;
					}

					if( in_array( (int) $sender->status, $senderMemberStatusesToStall, TRUE ) ){
						$results->stalled[]	= $message;
						if( !$dry )
							$this->stallMessage( $message );
						continue;
					}
					if( Model_Mail_Group_Member::STATUS_ACTIVATED !== (int) $sender->status ){		//  any other status: deactivated, rejected, unregistered, archived
						$results->rejected[]	= $message;
						if( !$dry )
							$this->rejectMessage( $message );
						continue;
					}
					if( !$dry )
						$message->sentMails	= $this->forwardMessage( $message, $dry );
					$results->forwarded[]	= $message;
				}
				else{
					switch( (int) $group->type ){
						case Model_Mail_Group::TYPE_AUTOJOIN:
							if( !$dry ){
								$this->logicGroup->autojoinMemberByMessage( $groupId, $message );
								$message	= $this->checkId( $message->mailGroupMessageId );
								$this->stallMessage( $message );								//  until sender has confirmed address, see mail Autojoined
							}
							$results->stalled[]	= $message;
							break;
						case Model_Mail_Group::TYPE_JOIN:
						case Model_Mail_Group::TYPE_REGISTER:
						case Model_Mail_Group::TYPE_INVITE:
							$results->rejected[]	= $message;
							if( !$dry )
								$this->rejectMessage( $message );
							break;
					}
				}
			}
			catch( DomainException $e ){										//  message can never be forwarded: reject instead of retrying on every run
				$results->rejected[]	= $message;
				if( !$dry )
					$this->rejectMessage( $message );
			}
			catch( Throwable $t ){												//  one failing message must not block the others, it is tried again on next run
				$results->failed[$message->mailGroupMessageId]	= $t->getMessage();
			}
		}
		return $results;
	}

	/**
	 *	@param		int|string		$groupId
	 *	@param		bool			$dry
	 *	@return		object
	 *	@throws		ReflectionException
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function handleStalledGroupMessages( int|string $groupId, bool $dry = FALSE ): object
	{
		$group		= $this->logicGroup->checkGroupId( $groupId );

		$results	= (object) [
			'forwarded'	=> [],
			'rejected'	=> [],
			'failed'	=> [],
		];
		$indices	= [
			'mailGroupId'	=> $groupId,
			'status'		=> Model_Mail_Group_Message::STATUS_STALLED,
		];
		$orders		= ['createdAt' => 'ASC'];
		$messages	= $this->modelMessage->getAllByIndices( $indices, $orders );
		foreach( $messages as $message ){
			try{
				$member	= $this->logicGroup->getGroupMember( $message->mailGroupMemberId );
				$waitingStatuses	= [
					Model_Mail_Group_Member::STATUS_REGISTERED,
					Model_Mail_Group_Member::STATUS_CONFIRMED,
					Model_Mail_Group_Member::STATUS_ACTIVATED,
				];
				if( !$member || !in_array( (int) $member->status, $waitingStatuses, TRUE ) ){		//  sender removed, rejected, deactivated or left meanwhile
					$results->rejected[]	= $message;
					if( !$dry )
						$this->rejectMessage( $message );
					continue;
				}
				if( $member && $member->status == Model_Mail_Group_Member::STATUS_ACTIVATED ){
					$message->sentMails	= $this->forwardMessage( $message, $dry );
					$results->forwarded[]	= $message;
				}
			}
			catch( DomainException $e ){										//  message can never be forwarded: reject instead of retrying on every run
				$results->rejected[]	= $message;
				if( !$dry )
					$this->rejectMessage( $message );
			}
			catch( Throwable $t ){												//  one failing message must not block the others, it is tried again on next run
				$results->failed[$message->mailGroupMessageId]	= $t->getMessage();
			}
		}
		return $results;
	}


	//  --  PROTECTED METHODS  --  //

	protected function __onInit(): void
	{
		$this->logicGroup	= Logic_Mail_Group::getInstance( $this->env );
		$this->modelMember	= new Model_Mail_Group_Member( $this->env );
		$this->modelMessage	= new Model_Mail_Group_Message( $this->env );
/*		$this->modelGroup	= new Model_Mail_Group( $this->env );
		$this->modelServer	= new Model_Mail_Group_Server( $this->env );
		$this->modelUser	= new Model_User( $this->env );
		$this->logicMail	= Logic_Mail::getInstance( $this->env );*/
	}

	/**
	 *	@param		object		$message
	 *	@param		bool		$dryMode
	 *	@return		array
	 *	@throws		ReflectionException
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	protected function forwardMessage( object $message, bool $dryMode = FALSE ): array
	{
		$group	= $this->logicGroup->getGroup( $message->mailGroupId, TRUE );
		$allowedMessageStatuses	= [
			Model_Mail_Group_Message::STATUS_NEW,
			Model_Mail_Group_Message::STATUS_STALLED,
		];
		if( !in_array( (int) $message->status, $allowedMessageStatuses ) )
			throw new RuntimeException( 'Only new or stalled messages can be sent' );
		if( !$message->mailGroupMemberId )
			throw new RuntimeException( 'Message sender is not assigned to a group member' );
		$mailObject	= $this->getMessageObject( (int) $message->mailGroupMessageId );
		$hasContent	= FALSE;
		foreach( $mailObject->getParts( TRUE ) as $part )
			$hasContent	= $hasContent || '' !== trim( $part->getContent() );
		if( !$hasContent )																	//  permanent problem: retrying will not help
			throw new DomainException( 'Message has no content' );

		$mails		= [];
		$errors		= [];
		$members	= $this->logicGroup->getGroupMembers( $group->mailGroupId, TRUE );
		foreach( $members as $member ){
			try{																					//  one failing receiver must not stop forwarding to others
				$mails[]	= $this->forwardMessageToMember( $message, $member, $dryMode );
			}
			catch( Throwable $t ){
				$errors[]	= $member->address.': '.$t->getMessage();
			}
		}
		if( 0 !== count( $errors ) && 0 === count( $mails ) )								//  nothing sent at all: keep status, so message is tried again on next run
			throw new RuntimeException( 'Forwarding message #'.$message->mailGroupMessageId.' failed: '.join( '; ', $errors ) );
		foreach( $errors as $error )														//  partly sent: note failed receivers, but do not send again to others
			$this->env->getLog()?->log( 'error', 'Forwarding message #'.$message->mailGroupMessageId.' failed for '.$error );
		if( !$dryMode )
			$this->setMessageStatus(
				$message->mailGroupMessageId,
				Model_Mail_Group_Message::STATUS_FORWARDED,
				__METHOD__
			);
		return $mails;
	}

	/**
	 *	Returns ID of message already imported into group by its mail message ID, if any.
	 *	Uses prepared statement, since query builder of models would treat message IDs like <...> as operators.
	 *	@param		int|string		$groupId
	 *	@param		string			$messageId
	 *	@return		string|NULL
	 */
	protected function findImportedMessageId( int|string $groupId, string $messageId ): ?string
	{
		$query		= 'SELECT mailGroupMessageId FROM '.$this->modelMessage->getName().' WHERE mailGroupId = ? AND messageId = ? LIMIT 1';
		$statement	= $this->env->getDatabase()->prepare( $query );
		$statement->execute( [(int) $groupId, $messageId] );
		$id			= $statement->fetchColumn();
		return FALSE !== $id ? (string) $id : NULL;
	}

	/**
	 *	Detects bounces, auto replies and own forwarded mails, which must not be forwarded to the group.
	 *	@param		MailMessage		$message
	 *	@param		string			$groupAddress
	 *	@return		bool
	 */
	protected function isAutomaticMail( MailMessage $message, string $groupAddress ): bool
	{
		$headers	= $message->getHeaders();
		$value		= static function( string $name ) use ( $headers ): ?string {
			return $headers->hasField( $name ) ? strtolower( trim( $headers->getField( $name )->getValue() ) ) : NULL;
		};
		if( NULL !== ( $autoSubmitted = $value( 'Auto-Submitted' ) ) && 'no' !== $autoSubmitted )
			return TRUE;																		//  RFC 3834: auto-generated or auto-replied
		if( NULL !== $value( 'X-Autoreply' ) || NULL !== $value( 'X-Autorespond' ) )
			return TRUE;
		if( in_array( $value( 'Precedence' ), ['bulk', 'junk', 'auto_reply'], TRUE ) )
			return TRUE;
		if( '<>' === $value( 'Return-Path' ) )													//  null envelope sender: delivery status notification
			return TRUE;
		if( str_contains( $value( 'Content-Type' ) ?? '', 'multipart/report' ) )
			return TRUE;
		foreach( $headers->getFieldsByName( 'X-Loop' ) as $field )								//  own forwarded mail came back
			if( str_contains( strtolower( $field->getValue() ), strtolower( $groupAddress ) ) )
				return TRUE;
		$localPart	= strtolower( $message->getSender()?->getLocalPart() ?? '' );
		return in_array( $localPart, ['mailer-daemon', 'postmaster'], TRUE );
	}

	/**
	 *	Renders address with encoded display name for mail header.
	 *	Address objects of mail library render names unencoded, so this is done here.
	 *	@param		string		$name		Display name, already sanitized
	 *	@param		string		$address
	 *	@return		string
	 */
	protected function renderAddressHeader( string $name, string $address ): string
	{
		$encoded	= MailHeaderEncoding::getInstance()->encodeIfNeeded( $name );
		if( $encoded === $name )																//  plain name: quote to be safe for dots and colons
			$encoded	= '"'.$name.'"';
		return $encoded.' <'.$address.'>';
	}

	/**
	 *	@param		object|int|string	$messageObjectOrId
	 *	@param		object|int|string	$memberObjectOrId
	 *	@param		bool				$dry
	 *	@return		MailMessage|void
	 *	@throws		ReflectionException
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	protected function forwardMessageToMember( object|int|string $messageObjectOrId, object|int|string $memberObjectOrId, bool $dry = FALSE )
	{
		if( is_object( $messageObjectOrId ) )
			$message	= $messageObjectOrId;
		else if( is_int( $messageObjectOrId ) )
			$message	= $this->checkId( $messageObjectOrId );
		else
			throw new InvalidArgumentException( 'No valid message object or ID given' );

		if( is_object( $memberObjectOrId ) )
			$member	= $memberObjectOrId;
		else if( is_int( $memberObjectOrId ) )
			$member	= $this->logicGroup->checkMemberId( $memberObjectOrId );
		else
			throw new InvalidArgumentException( 'No valid member object or ID given' );

		$group		= $this->logicGroup->checkGroupId( $message->mailGroupId );
		if( !$group )
			throw new InvalidArgumentException( 'Invalid group ID' );

		if( !$message->mailGroupMemberId )
			throw new RuntimeException( 'Message sender is not assigned' );
		$senderMember		= $this->logicGroup->getGroupMember( $message->mailGroupMemberId );
		if( !$senderMember )
			throw new RuntimeException( 'Message sender is not valid' );
		$senderName		= Logic_Mail_Group::sanitizeName( $senderMember->title );

		$mailObject		= $this->getMessageObject( (int) $message->mailGroupMessageId );
		$forwardMail	= new MailMessage();
		foreach( $mailObject->getParts( TRUE ) as $part ){
			$part->setEncoding( 'base64' );
			if( strlen( trim( $part->getContent() ) ) )
				$forwardMail->addPart( $part );
		}
		if( !count( $forwardMail->getParts( TRUE ) ) )
			throw new RuntimeException( 'Message has no content parts' );

		//  envelope sender (SMTP MAIL FROM) gets bounces: use bounce address, so bounces do not return into group mailbox
		$bounceAddress	= Logic_Mail_Group::isValidAddress( $group->bounce ?? '' ) ? $group->bounce : $group->address;
		$forwardMail->setSender( new MailAddress( $bounceAddress ) );
		//  send as group, since sending as member via group SMTP server fails SPF and DMARC checks of receivers
		$forwardMail->getHeaders()->removeFieldByName( 'From' );
		$forwardMail->addHeaderPair( 'From', $this->renderAddressHeader(
			sprintf( '%s via %s', '' !== $senderName ? $senderName : $senderMember->address, Logic_Mail_Group::sanitizeName( $group->title ) ),
			$group->address
		) );
		$forwardMail->addReplyTo( new MailAddress( $group->address ) );
		$forwardMail->addHeaderPair( 'X-Original-From', '' !== $senderName ? $this->renderAddressHeader( $senderName, $senderMember->address ) : $senderMember->address );
		$forwardMail->addHeaderPair( 'X-Loop', $group->address );								//  to detect own mails returning into group mailbox
		$subject	= trim( $mailObject->getSubject() ?? '' );
		$forwardMail->setSubject( '' !== $subject ? $subject : '(no subject)' );					//  mail library does not render mails without subject
		$forwardMail->addHeaderPair( 'Precedence', 'list' );
		$forwardMail->addHeaderPair( 'List-Post', '<mailto:'.$group->address.'>' );
		if( $bounceAddress !== $group->address )
			$forwardMail->addHeaderPair( 'Errors-To', $bounceAddress );
		$recipientName	= Logic_Mail_Group::sanitizeName( $member->title );
		$forwardMail->addRecipient( new MailAddress( $member->address ), '' !== $recipientName ? $recipientName : NULL );	//  name is encoded by mail library this way
//		remark( '    Send to: '.$recipient->get() );
		if( !$dry ){
			/** @var array<MailTransportResult> $results */
			$results	= $this->getTransport( $message->mailGroupId )->send( $forwardMail );
			foreach( $results as $result )
				if( MailTransportResult::STATUS_SUCCESS !== $result->getStatus() )
					throw new RuntimeException( 'Sending failed: '.( $result->getMessage() ?? $result->getStatus() ) );
		}
		return $forwardMail;
	}

	/**
	 *	@return		object
	 *	@throws		ReflectionException
	 */
	protected function getMailGroupLogic(): object
	{
		return $this->env->getLogic()->get( 'mailGroupMessage' );
	}

	protected function getTransport( $groupId )
	{
		$groupId	= (int) $groupId;
		if( !array_key_exists( $groupId, $this->transports ) ){
			$group	= $this->logicGroup->checkGroupId( $groupId );
			$server	= $this->logicGroup->checkServerId( $group->mailGroupServerId );
			$this->transports[$groupId]  = new SMTP(
				$server->smtpHost,
				(int) $server->smtpPort,
				$group->address,
				$group->password
			);
		}
		return $this->transports[$groupId];
	}

	/**
	 *	@param		object|int|string		$messageObjectOrId
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function rejectMessage( object|int|string $messageObjectOrId ): void
	{
		if( is_object( $messageObjectOrId ) )
			$message	= $messageObjectOrId;
		else if( is_int( $messageObjectOrId ) )
			$message	= $this->checkId( $messageObjectOrId );
		else
			throw new InvalidArgumentException( 'No valid message object or ID given' );

		$this->setMessageStatus(
			$message->mailGroupMessageId,
			Model_Mail_Group_Message::STATUS_REJECTED,
			__METHOD__
		);
		//	... @todo send mail to sender
	}

	/**
	 *	@param		object|int|string		$messageObjectOrId
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function stallMessage( object|int|string $messageObjectOrId ): void
	{
		if( is_object( $messageObjectOrId ) )
			$message	= $messageObjectOrId;
		else if( is_int( $messageObjectOrId ) )
			$message	= $this->checkId( $messageObjectOrId );
		else
			throw new InvalidArgumentException( 'No valid message object or ID given' );

		$this->setMessageStatus(
			$message->mailGroupMessageId,
			Model_Mail_Group_Message::STATUS_STALLED,
			__METHOD__
		);
		//	... @todo send mail to sender
	}

	//  --  PRIVATE METHODS  --  //

	/**
	 *	@param		int|string		$messageId
	 *	@param		int				$status
	 *	@param		?string			$method
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	private function setMessageStatus( int|string $messageId, int $status, ?string $method = NULL ): void
	{
		$message	= $this->checkId( $messageId );
		$data		= [
			'status'		=> $status,
			'modifiedAt'	=> time(),
		];
		$this->modelMessage->edit( $messageId, $data );
		$payload	= [
			'before'	=> $message,
			'changes'	=> $data,
			'method'	=> $method,
		];
		$this->env->getCaptain()->callHook( 'MailGroupMessage', 'change', $this, $payload );
	}
}
