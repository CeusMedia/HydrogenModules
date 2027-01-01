<?php
declare(strict_types=1);

use CeusMedia\Common\Exception\Conversion as ConversionException;
use CeusMedia\Common\UI\HTML\PageFrame as HtmlPage;
use CeusMedia\Mail\Address as MailAddress;
use CeusMedia\Mail\Message as MailMessage;
use CeusMedia\Mail\Message\Part as MailPart;
use CeusMedia\Mail\Message\Part\Attachment as MailPartAttachment;
use CeusMedia\Mail\Message\Part\HTML as MailPartHTML;
use CeusMedia\Mail\Message\Part\InlineImage as MailPartInlineImage;
use CeusMedia\Mail\Message\Part\Text as MailPartText;

/**
 *	Converts stored mail objects, serialized with CeusMedia/Mail v1, to objects of CeusMedia/Mail v2.
 *
 *	Classes of v1 are not needed: the serial is read without creating objects of known classes.
 *	Unknown structures lead to an exception, so nothing gets lost silently.
 */
class Logic_Mail_LegacyConverter
{
	/** @var array<string,string> CLASS_MIGRATIONS		Map of outdated mail class names */
	public const CLASS_MIGRATIONS	= [
		'Mail_Auth_Password'		=> 'Mail_Auth_Local_Password',
		'Mail_Auth_Register'		=> 'Mail_Auth_Local_Register',
		'Mail_Shop_Order_Customer'	=> 'Mail_Shop_Customer_Ordered',
		'Mail_Shop_Order_Manager'	=> 'Mail_Shop_Manager_Ordered',
	];

	protected const CLASS_KEY		= '__PHP_Incomplete_Class_Name';

	/**
	 *	Indicates whether a mail object serial has been created with CeusMedia/Mail v1.
	 *	@param		string		$serial		Decompressed serial of mail object
	 *	@return		bool
	 */
	public static function isLegacySerial( string $serial ): bool
	{
		return str_contains( $serial, 'O:29:"CeusMedia\Mail\Header\Section"' )						//  namespace of v2 is CeusMedia\Mail\Message\Header
			&& !str_contains( $serial, 'O:37:"CeusMedia\Mail\Message\Header\Section"' );
	}

	/**
	 *	Converts mail object of v1 and sets new object, serial and mail class within given mail.
	 *	Raw mail will be removed, if set, since it needs to be rendered again.
	 *	@param		Entity_Mail		$mail		Mail with decompressed object serial
	 *	@return		void
	 *	@throws		ConversionException			if structure of stored object is not supported
	 *	@throws		ReflectionException
	 */
	public static function convert( Entity_Mail $mail ): void
	{
		$root	= @unserialize( $mail->objectSerial ?? '', ['allowed_classes' => FALSE] );
		if( !is_object( $root ) )
			throw new ConversionException( 'Mail object serial is not readable' );
		$data		= static::readObject( $root );
		$className	= $data[self::CLASS_KEY];
		$className	= self::CLASS_MIGRATIONS[$className] ?? $className;
		if( !class_exists( $className ) || !is_subclass_of( $className, Mail_Abstract::class ) )
			throw new ConversionException( 'Mail class "'.$className.'" is not available' );

		$reflection	= new ReflectionClass( $className );
		/** @var Mail_Abstract $instance */
		$instance	= $reflection->newInstanceWithoutConstructor();									//  constructor would generate a new mail
		$instance->mail	= static::convertMessage( static::readObject( $data['mail'] ?? NULL ), $mail );
		$reflection->getProperty( 'page' )->setValue( $instance, new HtmlPage() );

		$mail->mailClass		= $className;
		$mail->objectInstance	= $instance;
		$mail->raw				= NULL;
		$mail->rawInflated		= NULL;
		Logic_Mail_Compressor::compressMailObject( $mail );
	}

	//  --  PROTECTED  --  //

	/**
	 *	@param		array<string,mixed>		$data		Members of message object of v1
	 *	@param		Entity_Mail				$mail
	 *	@return		MailMessage
	 *	@throws		ConversionException
	 */
	protected static function convertMessage( array $data, Entity_Mail $mail ): MailMessage
	{
		$message	= new MailMessage();
		$message->setSubject( (string) ( $data['subject'] ?? $mail->subject ) );
		if( '' !== trim( (string) ( $data['userAgent'] ?? '' ) ) )
			$message->setUserAgent( $data['userAgent'] );

		$headers	= static::readObject( $data['headers'] ?? NULL );
		foreach( $headers['fields'] ?? [] as $fields ){
			foreach( is_array( $fields ) ? $fields : [$fields] as $field ){
				$field	= static::readObject( $field );
				if( !in_array( strtolower( $field['name'] ), ['from', 'to', 'cc', 'subject'], TRUE ) )	//  set by message itself
					$message->addHeaderPair( $field['name'], (string) $field['value'] );
			}
		}
		if( !$message->getHeaders()->hasField( 'Date' ) ){
			$timestamp	= $mail->sentAt ?: ( $mail->attemptedAt ?: $mail->enqueuedAt );
			$message->addHeaderPair( 'Date', date( 'D, d M Y H:i:s O', $timestamp ) );				//  otherwise rendering would set current date
		}

		$message->setSender( static::convertAddress( static::readObject( $data['sender'] ?? NULL ) ) );
		$recipients	= $data['recipients'] ?? [];
		foreach( $recipients as $recipient )
			$message->addRecipient( static::convertAddress( static::readObject( $recipient ) ) );
		if( [] === $recipients )																	//  recipient has been set on sending, only
			static::setRecipientFromMail( $message, $mail );

		foreach( array_merge( $data['parts'] ?? [], $data['attachments'] ?? [] ) as $part )
			$message->addPart( static::convertPart( static::readObject( $part ) ) );
		return $message;
	}

	/**
	 *	@param		array<string,mixed>		$data		Members of participant object of v1
	 *	@return		MailAddress
	 */
	protected static function convertAddress( array $data ): MailAddress
	{
		$address	= new MailAddress( $data['localPart'].'@'.$data['domain'] );
		if( '' !== trim( (string) ( $data['name'] ?? '' ) ) )
			$address->setName( $data['name'] );
		return $address;
	}

	/**
	 *	@param		array<string,mixed>		$data		Members of part object of v1
	 *	@return		MailPart
	 *	@throws		ConversionException
	 */
	protected static function convertPart( array $data ): MailPart
	{
		$content	= (string) ( $data['content'] ?? '' );
		$charset	= $data['charset'] ?? 'UTF-8';
		$encoding	= $data['encoding'] ?? 'base64';
		switch( $data[self::CLASS_KEY] ){
			case 'CeusMedia\Mail\Part\HTML':
				$part	= new MailPartHTML( $content, $charset, $encoding );
				break;
			case 'CeusMedia\Mail\Part\Text':
				$part	= new MailPartText( $content, $charset, $encoding );
				break;
			case 'CeusMedia\Mail\Part\Attachment':
			case 'CeusMedia\Mail\Part\InlineImage':
				$isImage	= 'CeusMedia\Mail\Part\InlineImage' === $data[self::CLASS_KEY];
				$part		= $isImage ? new MailPartInlineImage( (string) $data['id'] ) : new MailPartAttachment();
				$part->setContent( $content )->setEncoding( $encoding );
				if( isset( $data['fileName'] ) )
					$part->setFileName( $data['fileName'] );
				foreach( ['fileSize', 'fileATime', 'fileCTime', 'fileMTime'] as $key )
					if( isset( $data[$key] ) )
						$part->{'set'.ucfirst( $key )}( (int) $data[$key] );
				break;
			default:
				throw new ConversionException( 'Unsupported mail part: '.$data[self::CLASS_KEY] );
		}
		if( isset( $data['format'] ) )
			$part->setFormat( $data['format'] );
		if( isset( $data['mimeType'] ) )
			$part->setMimeType( $data['mimeType'] );
		return $part;
	}

	/**
	 *	Sets recipient by receiver of mail.
	 *	Invalid addresses, accepted by v1, are kept as header, only.
	 *	@param		MailMessage		$message
	 *	@param		Entity_Mail		$mail
	 *	@return		void
	 */
	protected static function setRecipientFromMail( MailMessage $message, Entity_Mail $mail ): void
	{
		try{
			$address	= new MailAddress( $mail->receiverAddress );
		}
		catch( InvalidArgumentException ){
			$message->addHeaderPair( 'To', trim( preg_replace( '/\s+/', ' ', $mail->receiverAddress ) ) );
			return;
		}
		$message->addRecipient( $address, $mail->receiverName );
	}

	/**
	 *	Returns members of an object of unknown class, including protected and private ones.
	 *	@param		mixed		$object
	 *	@return		array<string,mixed>
	 *	@throws		ConversionException
	 */
	protected static function readObject( mixed $object ): array
	{
		if( !is_object( $object ) )
			throw new ConversionException( 'Stored mail object is incomplete' );
		$list	= [];
		foreach( (array) $object as $key => $value )
			$list[preg_replace( '/^\0.*\0/', '', (string) $key )]	= $value;							//  remove visibility marker
		return $list;
	}
}
