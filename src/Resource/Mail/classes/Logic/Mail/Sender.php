<?php

/**
 *	@author		Christian Würker <christian.wuerker@ceusmedia.de>
 */

use CeusMedia\Common\Exception\NotSupported as NotSupportedException;
use CeusMedia\HydrogenFramework\Logic;
use CeusMedia\Mail\Message as MailMessage;
use CeusMedia\Mail\Transport\Local as LocalMailTransport;
use CeusMedia\Mail\Transport\Result as MailTransportResult;
use CeusMedia\Mail\Transport\SMTP as SmtpMailTransport;

/**
 *	Sends generated mails using the configured mail transport.
 *	The transport is created on first use and kept for further mails of this request or job run.
 *	Mail objects do not need an environment or transport for sending, so mails woken up from queue can be sent as they are.
 *	@author		Christian Würker <christian.wuerker@ceusmedia.de>
 */
class Logic_Mail_Sender extends Logic
{
	protected SmtpMailTransport|LocalMailTransport|NULL $transport	= NULL;

	protected bool $verbose			= FALSE;

	/**
	 *	Resolves receiver to data object having at least member 'email'.
	 *	@access		public
	 *	@param		integer|string|object	$receiver		User ID or data object of receiver (must have member 'email', should have 'userId' and 'username')
	 *	@return		object
	 *	@throws		RuntimeException						If receiver is given as ID but module Resource_Users is not installed
	 *	@throws		RuntimeException						If receiver is given as ID but user is not existing
	 *	@throws		InvalidArgumentException				If receiver is neither an object nor an ID
	 *	@throws		InvalidArgumentException				If receiver object is missing "email"
	 */
	public function resolveReceiver( int|string|object $receiver ): object
	{
		if( is_integer( $receiver ) || is_string( $receiver ) ){
			if( !$this->env->getModules()->has( 'Resource_Users' ) )
				throw new RuntimeException( 'Module "Resource_Users" is not installed' );
			$userId		= $receiver;
			$receiver	= ( new Model_User( $this->env ) )->get( $userId );
			if( NULL === $receiver )
				throw new RuntimeException( 'User with ID '.$userId.' is not existing' );
		}
		if( !is_object( $receiver ) )
			throw new InvalidArgumentException( 'Receiver is neither an object nor an ID' );

		if( empty( $receiver->email ) )
			throw new InvalidArgumentException( 'Receiver object is missing "email"' );

		return $receiver;
	}

	/**
	 *	Sends mail to receiver using configured transport.
	 *	The mail object itself stays unchanged, the receiver is set on a copy of its message.
	 *	@access		public
	 *	@param		Mail_Abstract			$mail			Generated mail to send
	 *	@param		integer|string|object	$receiver		User ID or data object of receiver (must have member 'email')
	 *	@return		void
	 *	@throws		RuntimeException						If receiver is given as ID but module Resource_Users is not installed
	 *	@throws		InvalidArgumentException				If receiver is neither an object nor an ID
	 *	@throws		InvalidArgumentException				If receiver object is missing "email"
	 *	@throws		ReflectionException						If mail logic construction failed
	 *	@throws		NotSupportedException					If configured transport type is invalid
	 *	@throws		RuntimeException						If message has no mail sender, receivers or body parts
	 *	@throws		RuntimeException						If connection to SMTP server failed
	 *	@throws		RuntimeException						If sending mail failed or has been rejected
	 */
	public function send( Mail_Abstract $mail, int|string|object $receiver ): void
	{
		$receiver	= $this->resolveReceiver( $receiver );

		//  deep copy: message holds header and recipient objects, which a shallow clone would share
		/** @var MailMessage $message */
		$message	= unserialize( serialize( $mail->mail ) );
		$message->addRecipient( $receiver->email );

		/** @var array<MailTransportResult> $results */
		$results	= $this->getTransport()->send( $message );
		foreach( $results as $result ){
			if( MailTransportResult::STATUS_SUCCESS !== $result->getStatus() )
				throw new RuntimeException( vsprintf( 'Sending mail to %s failed: %s', [
					$receiver->email,
					$result->getMessage() ?? $result->getStatus(),
				] ) );
		}
	}

	/**
	 *	Enables or disables verbose mode of transport.
	 *	Transport will be created again on next mail to send.
	 *	@access		public
	 *	@param		bool		$verbose
	 *	@return		static
	 */
	public function setVerbose( bool $verbose ): static
	{
		$this->verbose		= $verbose;
		$this->transport	= NULL;
		return $this;
	}


	//  --  PROTECTED  --  //


	/**
	 *	Returns transport by module configuration, created on first call.
	 *	@access		protected
	 *	@return		SmtpMailTransport|LocalMailTransport
	 *	@throws		ReflectionException			if mail logic construction failed
	 *	@throws		NotSupportedException		if configured transport type is invalid
	 */
	protected function getTransport(): SmtpMailTransport|LocalMailTransport
	{
		if( NULL === $this->transport ){
			/** @var SmtpMailTransport|LocalMailTransport $transport */
			$transport			= Logic_Mail_Transporter::getInstance( $this->env )->getTransportByConfig( $this->verbose );
			$this->transport	= $transport;
		}
		return $this->transport;
	}
}
