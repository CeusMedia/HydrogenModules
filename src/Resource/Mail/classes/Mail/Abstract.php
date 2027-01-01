<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\Alg\Text\Trimmer as TextTrimmer;
use CeusMedia\Common\Exception\Data\Missing as DataMissingException;
use CeusMedia\Common\Exception\FileNotExisting as FileNotExistingException;
use CeusMedia\Common\Exception\IO as IoException;
use CeusMedia\Common\Exception\NotSupported as NotSupportedException;
use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\Net\Reader as NetReader;
use CeusMedia\Common\UI\HTML\PageFrame as HtmlPage;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\Environment\Remote as RemoteEnvironment;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\View\Helper\Content as ContentHelper;
use CeusMedia\Mail\Address as Address;
use CeusMedia\Mail\Message as MailMessage;
use CeusMedia\TemplateEngine\Template;

/**
 *	Abstract mail class.
 *	Generates mail message, but does not send it.
 *	Sending is done by Logic_Mail (sendMail, handleMail) or Logic_Mail_Queue using Logic_Mail_Sender.
 *	Attention: This class needs to be extended by method generate().
 */
abstract class Mail_Abstract
{
	public const CONTENT_TYPE_HTML_GENERATED	= 'htmlGenerated';
	public const CONTENT_TYPE_HTML_RENDERED		= 'htmlRendered';
	public const CONTENT_TYPE_TEXT_GENERATED	= 'textGenerated';
	public const CONTENT_TYPE_TEXT_RENDERED		= 'textRendered';

	/**	@var		MailMessage				$mail			Mail object, build on construction */
	public MailMessage $mail;

	/**	@var		Environment				$env			Environment object */
	protected Environment $env;

	/**	@var		Dictionary				$config			Application configuration object */
	protected Dictionary $config;

	/**	@var		Dictionary				$options		Module configuration object */
	protected Dictionary $options;

	/** @var		Logic_Mail				$logicMail		Mail logic object */
	protected Logic_Mail $logicMail;

	/** @var		HtmlPage $page			Empty page object for HTML mails */
	protected HtmlPage $page;

//	/** @var		View 					$view			General view instance */
//	protected View $view;

	/** @var		Model_Mail_Template		$modelTemplate	Mail template model object */
	protected Model_Mail_Template $modelTemplate;

	/** @var		string					$baseUrl		Application base URL */
	protected string $baseUrl;

	/** @var		array					$bodyClasses	List of Stylesheet files to integrate into HTML body */
	protected array $addedStyles			= [];

	/** @var		array					$bodyClasses	List of classes to apply to HTML body */
	protected array $bodyClasses			= [];

	/** @var		array					$data			Data assigned for mail body generation, for HTML and text */
	protected array $data					= [];

	/** @var		array					$contents		Map of generated and rendered contents */
	protected array $contents				= [
		self::CONTENT_TYPE_HTML_GENERATED	=> '',
		self::CONTENT_TYPE_HTML_RENDERED	=> '',
		self::CONTENT_TYPE_TEXT_GENERATED	=> '',
		self::CONTENT_TYPE_TEXT_RENDERED	=> '',
	];

	/** @var		int|string				$templateId		ID of template to force to use on rendering of mail contents */
	protected int|string $templateId		= 0;

	/** @var		int						$priority		Priority to set on mail queue */
	protected int $priority					= Model_Mail::PRIORITY_DEFAULT;

	/** @var		string					$encodingHtml	Default encoding for HTML */
	protected string $encodingHtml			= 'quoted-printable';

	/** @var		string					$encodingHtml	Default encoding for subject */
	protected string $encodingSubject		= 'quoted-printable';

	/** @var		string					$encodingHtml	Default encoding for text */
	protected string $encodingText			= 'quoted-printable';

	/** @var		int						$toBeSentAt		Timestamp in future to send mail */
	protected int $toBeSentAt				= 0;

	/**
	 *	Static constructor.
	 *	@param		Environment		$env			Environment object
	 *	@param		array			$data			Map of template mail data
	 * 	@param		?string			$language		Language
	 *	@return		static
	 */
	public static function getInstance( Environment $env, array $data = [], ?string $language = NULL ): static
	{
		$className	= static::class;
		return new $className( $env, $data, $language );
	}

	/**
	 *	Constructor.
	 *	@access		public
	 *	@param		Environment		$env			Environment object
	 *	@param		array			$data			Map of template mail data
	 *	@param		?string			$language		Language
	 *	@throws		ReflectionException
	 */
	public function __construct( Environment $env, array $data = [], ?string $language = NULL )
	{
		$envClone	= clone( $env );
		if( NULL !== $language && $env->getLanguage()->getLanguage() !== $language ){
			$languageClone	= clone( $env->getLanguage() );											//  own language object, since env clone is shallow ...
			$languageClone->setLanguage( $language );												//  ... so switching language will not affect given environment
			$envClone->set( 'language', $languageClone );
		}

		$this->setEnv( $envClone );
		$this->modelTemplate	= new Model_Mail_Template( $envClone );
		$this->mail				= new MailMessage();
//		$this->view				= new View( $envClone );
		$this->page				= new HtmlPage();
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->logicMail		= $this->env->getLogic()->get( 'Mail' );
		$this->options			= $this->env->getConfig()->getAll( 'module.resource_mail.', TRUE );
		$this->config			= $this->env->getConfig();

		//  apply encoding settings from module config
		$this->encodingHtml			= $this->options->get( 'encoding.html', $this->encodingHtml );
		$this->encodingSubject		= $this->options->get( 'encoding.subject', $this->encodingSubject );
		$this->encodingText			= $this->options->get( 'encoding.text', $this->encodingText );

		$this->baseUrl	= !empty( $envClone->baseUrl ) ? $envClone->baseUrl : $this->config->get( 'app.base.url' );
		if( !$this->baseUrl )
			throw new RuntimeException( 'Mailing requires "app.base.url" to be set in application base config file' );
		$this->page->setBaseHref( $this->baseUrl );

		$this->mail->addHeaderPair( 'X-Auto-Response-Suppress', 'All' );
		$this->mail->setSender( $this->options->get( 'sender.system' ) );
		$this->data		= $data;
		$this->__onInit();
		$this->generate();
	}

	/**
	 *	Do not use all members for serialization.
	 *	@access		public
	 *	@return		array		List of allowed members during serialization
	 */
	public function __sleep()
	{
		return ['mail', 'page'];
	}

	/**
	 * @param		string			$filePath
	 * @param		string|NULL		$mimeType
	 * @param		string|NULL		$encoding
	 * @param		string|NULL		$fileName
	 * @return		static
	 * @throws		IoException
	 */
	public function addAttachment( string $filePath, ?string $mimeType = NULL, ?string $encoding = NULL, ?string $fileName = NULL ): static
	{
		$this->mail->addAttachment( $filePath, $mimeType, $encoding, $fileName );
		return $this;
	}

	/**
	 *	@return			array
	 */
	public function getAttachments(): array
	{
		return $this->mail->getParts( TRUE, FALSE, FALSE );
	}

	/**
	 *	Returns generated or rendered HTML or plain text content.
	 *	@param		string		$key		Content key (htmlGenerated, htmlRendered, textGenerated, textRendered)
	 *	@return		string|NULL
	 *	@throws		DomainException			if content key is not valid
	 */
	public function getContent( string $key ): ?string
	{
		if( !array_key_exists( $key, $this->contents ) )
			throw new DomainException( 'Invalid content key' );
		return $this->contents[$key];
	}

	public function getPage(): HtmlPage
	{
		return $this->page;
	}

	/**
	 *	Returns priority to set on mail queue.
	 *	One of Model_Mail::PRIORITY_*.
	 *	Default: Model_Mail::PRIORITY_DEFAULT.
	 *	@return		int
	 */
	public function getPriority(): int
	{
		return $this->priority;
	}

	/**
	 *	Returns set subject of mail.
	 *	@access		public
	 *	@return		string		Subject set for mail
	 */
	public function getSubject(): string
	{
		return $this->mail->getSubject();
	}

	/**
	 *	@return		string
	 */
	public function getTemplateId(): string
	{
		$template	= $this->getTemplateToUse( '0', TRUE, FALSE );
		if( $template )
			return $template->mailTemplateId;
		return '0';
	}

	/**
	 *	Returns timestamp mail to be sent at or after.
	 *	@return int
	 */
	public function getToBeSentAt(): int
	{
		return $this->toBeSentAt;
	}

	/**
	 *	Does nothing anymore, since mail objects do not hold a transport.
	 *	@param		bool		$verbose
	 *	@return		static
	 *	@deprecated	transport is handled by Logic_Mail_Sender, use its method setVerbose for verbose mode
	 *	@todo		remove in next major version
	 */
	public function initTransport( bool $verbose = FALSE ): static
	{
		return $this;
	}

	/**
	 *	Sends mail to an email address.
	 *	@access		public
	 *	@param		object|array			$user		User model object
	 *	@return		boolean					TRUE if success
	 *	@throws		DataMissingException	If user has no email address
	 *	@throws		RuntimeException		If message has no mail sender
	 *	@throws		RuntimeException		If message has no mail receivers
	 *	@throws		RuntimeException		If message has no mail body parts
	 *	@throws		RuntimeException		If connection to SMTP server failed
	 *	@throws		RuntimeException		If sending mail failed or has been rejected
	 *	@throws		ReflectionException
	 *	@throws		NotSupportedException	If configured transport type is invalid
	 *	@deprecated	use Logic_Mail::sendMail or Logic_Mail::handleMail instead
	 *	@todo		remove in next major version
	 */
	public function sendTo( object|array $user ): bool
	{
		if( is_array( $user ) )
			$user	= (object) $user;
		if( empty( $user->email ) )
			throw new DataMissingException( 'User object invalid: no email address' );
		Logic_Mail_Sender::getInstance( $this->env )->send( $this, $user );
		return TRUE;
	}

	/**
	 *	Sends mail to user by its entity object.
	 *	@access		public
	 *	@param		Entity_User			$user		Entity of User to send mail to
	 *	@return		boolean				TRUE if success
	 *	@throws		RuntimeException	If user has no email address
	 *	@throws		RuntimeException	If message has no mail sender
	 *	@throws		RuntimeException	If message has no mail receivers
	 *	@throws		RuntimeException	If message has no mail body parts
	 *	@throws		RuntimeException	If connection to SMTP server failed
	 *	@throws		RuntimeException	If sending mail failed or has been rejected
	 *	@throws		ReflectionException
	 *	@throws		NotSupportedException	If configured transport type is invalid
	 *	@deprecated	use Logic_Mail::sendMail or Logic_Mail::handleMailToUser instead
	 *	@todo		remove in next major version
	 */
	public function sendToUser( Entity_User $user ): bool
	{
		return $this->sendTo( $user );
	}

	/**
	 *	Sends mail to user by its user ID.
	 *	Attention: Module "Users" must be installed to use this feature.
	 *	@access		public
	 *	@param		int|string		$userId		ID of user to send mail to
	 *	@return		boolean						TRUE if success
	 *	@throws		ReflectionException
	 *	@throws		RuntimeException			If module Resource_Users is not installed
	 *	@throws		RuntimeException			If user ID is not existing
	 *	@throws		RuntimeException			If user has no email address
	 *	@throws		RuntimeException			If message has no mail sender
	 *	@throws		RuntimeException			If message has no mail receivers
	 *	@throws		RuntimeException			If message has no mail body parts
	 *	@throws		RuntimeException			If connection to SMTP server failed
	 *	@throws		RuntimeException			If sending mail failed or has been rejected
	 *	@throws		NotSupportedException		If configured transport type is invalid
	 *	@deprecated	use Logic_Mail::sendMail with user ID instead
	 *	@todo		remove in next major version
	 */
	public function sendToUserId( int|string $userId ): bool
	{
		Logic_Mail_Sender::getInstance( $this->env )->send( $this, $userId );
		return TRUE;
	}

	public function setToBeSentAt( DateTime|int $toBeSentAt ): static
	{
		if( $toBeSentAt instanceof DateTime )
			$this->toBeSentAt	= $toBeSentAt->getTimestamp();
		else
			$this->toBeSentAt	= $toBeSentAt;

		return $this;
	}

	/**
	 *	Set environment.
	 *	@param		Environment		$env
	 *	@return		static
	 */
	public function setEnv( Environment $env ): static
	{
		$this->env		= $env;
		return $this;
	}

	/**
	 *	Set priority to set on mail queue.
	 *	See Model_Mail::PRIORITY_*.
	 *	@param		int			$priority
	 *	@return		static
	 */
	public function setPriority( int $priority ): static
	{
		if( !in_array( $priority, Model_Mail::PRIORITIES ) )
			throw new RangeException( 'Invalid priority' );
		$this->priority	= $priority;
		return $this;
	}

	/**
	 *	Sets address of mail sender.
	 *	@access		public
	 *	@param		Address|string		$sender		Mail address of sender
	 *	@return		static
	 */
	public function setSender( Address|string $sender ): static
	{
		$this->mail->setSender( $sender );
		return $this;
	}

	/**
	 *	Sets mail subject.
	 * 	It is possible to auto-prepend a prefix which can be defined by mail module.
	 *	It is also possible to insert subject into a template defined by mail module.
	 *	Attention: If both prefix and template are defined and enabled by method call, the prefix will be prepended to the template result.
	 *	@access		public
	 *	@param		string		$subject		Mail subject to set
	 *	@param		boolean		$usePrefix		Flag: Prepend mail subject prefix defined by mail module
	 *	@param		boolean		$useTemplate	Flag: Insert subject into mail subject prefix defined by mail module
	 *	@return		static
	 *	@throws		ReflectionException
	 */
	public function setSubject( string $subject, bool $usePrefix = TRUE, bool $useTemplate = TRUE ): static
	{
		$template	= $this->options->get( 'subject.template' );
		$prefix		= $this->options->get( 'subject.prefix' );

		if( $useTemplate && strlen( trim( $template ) ) )
			$subject	= sprintf( $template, $subject );
		if( $usePrefix && strlen( trim( $prefix ) ) )
			$subject	= trim( $prefix ).' '.$subject;

		$host	= '';
		if( $this->env instanceof RemoteEnvironment){
			$host	= parse_url( $this->env->url, PHP_URL_HOST );
		}
		else if( $this->env instanceof WebEnvironment){
			$host	= parse_url( $this->baseUrl, PHP_URL_HOST );
		}

		$subject	= Template::renderString( $subject, ['app' => [
			'title'	=> $this->env->getConfig()->get( 'app.name' ),
			'host'	=> $host,
		]] );
		$this->mail->setSubject( TextTrimmer::trimCentric( $subject, 255 ) );
		return $this;
	}

	//  --  PROTECTED  --  //

	/**
	 *	This method is called after construction is done and right before generation takes place.
	 *	Extend this method in your mail class if you need to provide general resources to many methods.
	 *	Extend this method in an abstract module mail class if you have many mail classes in need of same resources.
	 *	ATTENTION: Please remember to mark new members as protected, if set by your extension!
	 *	ATTENTION: Please note possibly thrown resource exceptions!
	 *	@access		protected
	 *	@return		void
	 */
	protected function __onInit(): void
	{
	}

	protected function addBodyClass( string $class ): static
	{
		if( strlen( trim( $class ) ) )
			$this->bodyClasses[]	= $class;
		return $this;
	}

	protected function addCommonStyle( string $filePath ): bool
	{
		$config		= $this->env->getConfig();
		$path		= $config->get( 'path.themes' ).'/common/css/';
		return $this->addStyle( $path.$filePath );
	}

	/**
	 *	Adds HTML body part to mail. Alias for setHtml.
	 *	@access		protected
	 *	@param		string		$html		HTML mail body to add to mail
	 *	@return		static
	 *	@see		http://wiki.apache.org/spamassassin/Rules/BASE64_LENGTH_78_79
	 *	@deprecated	use setHtml instead
	 *	@todo		to be removed
	 *	@throws		Exception
	 */
	protected function addHtmlBody( string $html ): static
	{
		\CeusMedia\HydrogenFramework\Deprecation::getInstance()
			->setVersion( $this->env->getModules()->get( 'Resource_Mail' )->version->current )
			->setErrorVersion( '0.8.9' )
			->setExceptionVersion( '0.9' )
			->message( 'Abstract_Mail::addHtmlBody is deprecated, use ::setHtml instead' );
		return $this->setHtml( $html );
	}

	/**
	 *	Adds plain text body part to mail. Alias for setText.
	 *	@access		protected
	 *	@param		string		$text		Plain text mail body to add to mail
	 *	@return		static
	 *	@return		static
	 *	@deprecated	use setText instead
	 *	@todo		to be removed
	 *	@throws		Exception
	 */
	protected function addTextBody( string $text ): static
	{
		\CeusMedia\HydrogenFramework\Deprecation::getInstance()
			->setVersion( $this->env->getModules()->get( 'Resource_Mail' )->version->current )
			->setErrorVersion( '0.8.9' )
			->setExceptionVersion( '0.9' )
			->message( 'Abstract_Mail::addTextBody is deprecated, use ::setText instead' );
		$this->setText( $text );
		return $this;
	}

	protected function addPrimerStyle( string $fileName ): bool
	{
		$config		= $this->env->getConfig();
		$path		= $config->get( 'path.themes' ).$config->get( 'layout.primer' ).'/css/';
		return $this->addStyle( $path.$fileName );
	}

	protected function addScriptFile( string $fileName ): bool
	{
		$filePath	= $this->env->getConfig()->get( 'path.scripts' ).$fileName;
		if( !file_exists( $filePath ) )
			return FALSE;
		$script	= FileReader::load( $filePath );
		$tag	= HtmlTag::create( 'script', $script, ['type' => 'text/javascript'] );
		$this->page->addHead( $tag );
		return TRUE;
	}

	/**
	 *	Adds a style file (CSS) to page header by file URI from app root.
	 *	Ignores already added style files.
	 *	@access		protected
	 *	@param		string		$filePath		URI of file from app root
	 *	@return		boolean		TRUE if file was added, FALSE if not found or already added
	 */
	protected function addStyle( string $filePath ): bool
	{
		if( !file_exists( $filePath ) )
			return FALSE;
		if( in_array( $filePath, $this->addedStyles ) )
			return FALSE;
		$style	= FileReader::load( $filePath );
//		$style	= str_replace( '(/lib/', '(http://'.getEnv( 'HTTP_HOST' ).'/lib/', $style );

		$path	= dirname( $filePath );
		$style	= str_replace( '(../../../', '('.$this->env->url.dirname( $path, 3 ) .'/', $style );
		$style	= str_replace( '(../../', '('.$this->env->url.dirname( $path, 2 ) .'/', $style );
		$style	= str_replace( '(../', '('.$this->env->url.dirname( $path ).'/', $style );
		$tag	= HtmlTag::create( 'style', $style, ['type' => 'text/css'] );
		$this->page->addHead( $tag );
		$this->addedStyles[]	= $filePath;
		return TRUE;
	}

	protected function addThemeStyle( string $filePath ): bool
	{
		$config		= $this->env->getConfig();
		$path		= $config->get( 'path.themes' ).$config->get( 'layout.theme' ).'/css/';
		return $this->addStyle( $path.$filePath );
	}

	/**
	 *	@param		string			$content
	 *	@param		int|string		$templateId
	 *	@param		array			$additionalPlaceholders
	 *	@return		string
	 *	@throws		IoException
	 *	@throws		NotSupportedException		Remote images are not supported, yet
	 */
	protected function applyTemplateToHtml( string $content, int|string $templateId = '0', array $additionalPlaceholders = [] ): string
	{
		$messenger	= $this->env->getMessenger();
		$template	= $this->getTemplateToUse( $templateId, TRUE, FALSE );
		if( !$template )
			return $content;
		$wordsMain		= $this->env->getLanguage()->getWords( 'main' );
		$baseUrl		= $this->env->getBaseUrl();

		$contentFull	= $this->realizePlaceholders( $template->html, ['content' => $content] );
		$contentFull	= $this->realizePlaceholders( $contentFull, [
			'app.email'		=> $this->env->getConfig()->get( 'app.email' ),
			'app.url'		=> $baseUrl,
			'app.host'		=> parse_url( $baseUrl, PHP_URL_HOST ),
			'app.path'		=> rtrim( parse_url( $baseUrl, PHP_URL_PATH ), '/' ),
			'app.title'		=> $wordsMain['main']['title'],
			'template.css'	=> $template->css,
		] );
		$contentFull	= $this->realizePlaceholders( $contentFull, $additionalPlaceholders );

		if( $template->images ){
			if( strlen( trim( $template->images ) ) && preg_match( "/^[a-z0-9]/", $template->images ) )
				$template->images	= json_encode( explode( ",", $template->images ) );
			foreach( json_decode( $template->images, TRUE ) as $nr => $image ){
				if( str_starts_with( $image, 'http' ) )
					throw new NotSupportedException( 'Not implemented yet' );
				else{
					$imageFile	= $this->detectTemplateFile( $image );
					if( NULL === $imageFile ){
						$this->env->getLog()->log( 'error', 'Loading image from "'.$image.'" failed' );
						$messenger->noteError( 'Loading image from "'.$this->env->uri.$image.'" failed.' );
						continue;
					}
				}
				$this->mail->addInlineImage( 'image'.( $nr + 1), $imageFile, NULL, 'base64' );
			}
		}

		if( $template->styles ){
			if( strlen( trim( $template->styles ) ) && preg_match( "/^[a-z0-9]/", $template->styles ) )
				$template->styles	= json_encode( explode( ",", $template->styles ) );
			foreach( json_decode( $template->styles, TRUE ) as $style ){
				if( str_starts_with( $style, 'http' ) ){
					try{
						$content = NetReader::readUrl( $style );
					}
					catch( Exception $e ){
						$messenger->noteError( 'Loading mail style from "'.$style.'" failed: '.$e->getMessage() );
						continue;
					}
				}
				else{
					$styleFile	= $this->detectTemplateFile( $style );
					if( NULL === $styleFile ){
						$messenger->noteError( 'Loading mail style from "'.$this->env->uri.$style.'" failed.' );
						continue;
					}
					$content	= FileReader::load( $styleFile );
				}
	//			$content	= preg_replace( '/\/\*.*\*\//su', '', $content );
				$styleTag	= HtmlTag::create( 'style', $content, ['type' => 'text/css'] );
				$this->page->addHead( $styleTag );
			}
		}
		if( $template->css ){
			$styleTag	= HtmlTag::create( 'style', $template->css, ['type' => 'text/css'] );
			$this->page->addHead( $styleTag );
		}
		return $contentFull;
	}

	/**
	 *	Applies detected mail template to generated mail content, if available.
	 *
	 *	@access		protected
	 *	@param		string			$content		...
	 *	@param		int|string|NULL		$templateId		ID of template to use in favor of defaults (must be usable)
	 *	@return		string						Fully rendered content
	 */
	protected function applyTemplateToText( string $content, int|string|NULL $templateId = NULL, array $additionalPlaceholders = [] ): string
	{
		$template	= $this->getTemplateToUse( $templateId, TRUE, FALSE );
		if( !$template )
			return $content;
		$wordsMain		= $this->env->getLanguage()->getWords( 'main' );
		$baseUrl		= $this->env->getBaseUrl();
		return $this->realizePlaceholders(
			$this->realizePlaceholders( $template->plain, [
				'content'		=> $content,
				'template.css'	=> $template->css,
				'app.email'		=> $this->env->getConfig()->get( 'app.email' ),
				'app.url'		=> $baseUrl,
				'app.host'		=> parse_url( $baseUrl, PHP_URL_HOST ),
				'app.path'		=> rtrim( parse_url( $baseUrl, PHP_URL_PATH ), '/' ),
				'app.title'		=> $wordsMain['main']['title'],
			] ), $additionalPlaceholders );
	}

	/**
	 *	Create mail body and sets subject and body on mail object.
	 *	By using methods setText and setHtml to assign generated contents,
	 *	a detected mail template will be applied,
	 *	the mail object will receive the rendered contents as new mail parts and
	 *	generated and rendered contents will be stored in mail class as contents.
	 *	@abstract
	 *	@access		protected
	 *	@return		static
	 *	@example
	 *		$wordsMain		= $this->env->getLanguage()->getWords( 'main' );
	 *		$wordsModule	= $this->env->getLanguage()->getWords( 'myModule' );
	 *
	 *		$configMain		= $this->env->getConfig();
	 *		$configModule	= $this->env->getConfig()->getAll( 'module.myModule.', TRUE );				//  @todo change this!
	 *
	 *		$templateId		= (int) $configModule->get( 'mailTemplateId' );
	 *
	 *		$this->setSubject( $wordsModule['mails']['onMyEvent'] );
	 *
	 *		$bodyText		= $this->view->loadContentFile( 'mails/myModule/myEvent.txt', $data );
	 *		$this->setText( $bodyText, $templateId );
	 *
	 *		$bodyHtml		= $this->view->loadContentFile( 'mails/myModule/myEvent.html', $data );
	 *		$this->setHtml( $bodyHtml, $templateId );
	 *		return $this;
	 */
	abstract protected function generate(): static;

	/**
	 *	Finds image or style file of mail template, within this app or its frontend (if this app is a backend).
	 *	@param		string		$filePath		File path relative to app root
	 *	@return		string|NULL
	 *	@throws		ReflectionException
	 */
	protected function detectTemplateFile( string $filePath ): ?string
	{
		if( file_exists( $this->env->uri.$filePath ) )
			return $this->env->uri.$filePath;
		if( $this->env->getModules()->has( 'Resource_Frontend' ) ){
			$frontendPath	= Logic_Frontend::getInstance( $this->env )->getPath();
			if( file_exists( $frontendPath.$filePath ) )
				return $frontendPath.$filePath;
		}
		return NULL;
	}

	/**
	 *	Get template to use.
	 *	Having a template ID set, this template will be forced.
	 *	Needed for preview and testing.
	 *
	 *	Otherwise, detects the best template to use by looking for:
	 *	- given template ID, realizing mail settings of mail class of a module
	 *	- active mail template ID within database
	 *	- default mail template ID of mail resource module of frontend application (if considered)
	 *	- default mail template ID of mail resource module
	 *	The first of these templates being usable will be stored and returned.
	 *	@access		public
	 *	@param		string			$preferredTemplateId	Template ID to override database and module defaults, if usable
	 *	@param		boolean			$considerFrontend		Flag: consider mail resource module of frontend, if available
	 *	@param		boolean			$strict					Flag: throw exception if something goes wrong
	 *	@return		Entity_Mail_Template|NULL				Model entity object of detected mail template
	 */
	protected function getTemplateToUse( string $preferredTemplateId = '0', bool $considerFrontend = FALSE, bool $strict = TRUE ): ?object
	{
		if( $this->templateId )
			if( ( $template = $this->modelTemplate->get( $this->templateId ) ) )
				return $template;
		return $this->logicMail->detectTemplateToUse( $preferredTemplateId, $considerFrontend, $strict );
	}

	/**
	 *	Loads View Class of called Controller.
	 *	@access		protected
	 *	@param		string			$topic		Locale file key, e.g. test/my
	 *	@param		string|NULL		$section	Section in locale file
	 *	@return		array
	 */
	protected function getWords( string $topic, ?string $section = NULL ): array
	{
		$language	= $this->env->getLanguage();
		if( !$language->hasWords( $topic ) )
			$language->load( $topic );
		if( empty( $section ) )
			return $language->getWords( $topic );
		return $language->getSection( $topic, $section );
	}

	/**
	 *	@param		string		$filePath
	 *	@param		array		$data
	 *	@return		string
	 *	@throws		ReflectionException
	 *	@throws		FileNotExistingException	if file is not existing
	 *	@throws		FileNotExistingException	if given path is not a file
	 */
	protected function loadContentFile( string $filePath, array $data = [] ): string
	{
		$helper	= new ContentHelper( $this->env );
		return $helper->setFileKey( $filePath )->setData( $data )->render();
	}

	/**
	 * @param string $content
	 * @param array $replacements
	 * @return string
	 */
	protected function realizePlaceholders( string $content, array $replacements = [] ): string
	{
		foreach( $replacements as $key => $value )
			$content	= str_replace( '[#'.$key.'#]', $value ?? '', $content );
		return $content;
	}

	/**
	 *	Sends mail to directly email address using configured transport.
	 *	ATTENTION: You SHOULD NOT use this method unless you REALLY NEED to.
	 *	Please use one of these methods instead: sendToUser(int $userId), sendTo(obj $user)
	 *	@access		protected
	 *	@param		Address|string		$email		Target email address
	 *	@return		boolean				TRUE if success
	 *	@throws		RuntimeException	if message has no mail sender
	 *	@throws		RuntimeException	if message has no mail receivers
	 *	@throws		RuntimeException	if message has no mail body parts
	 *	@throws		RuntimeException	if connection to SMTP server failed
	 *	@throws		RuntimeException	if sending mail failed or has been rejected
	 *	@throws		ReflectionException
	 *	@throws		NotSupportedException	if configured transport type is invalid
	 *	@deprecated	use Logic_Mail::sendMail instead
	 *	@todo		remove in next major version
	 */
	protected function sendToAddress( Address|string $email ): bool
	{
		$address	= $email instanceof Address ? $email->getAddress() : $email;
		Logic_Mail_Sender::getInstance( $this->env )->send( $this, (object) ['email' => $address] );
		return TRUE;
	}

	/**
	 *	Sets HTML body part of mail.
	 *	Applies mail template.
	 *	Realizes left placeholder by set data.
	 *	Stores given (generated) and rendered contents.
	 *	Adds rendered content as new mail part.
	 *	@access		protected
	 *	@param		string			$content			HTML mail body to set
	 *	@param		int|string		$templateId			ID of mail template to use in favor
	 *	@param		array			$additionalPlaceholders
	 *	@param		bool			$strict
	 *	@return		static
	 *	@throws		IoException
	 *	@throws		NotSupportedException			Remote images are not supported, yet
	 */
	protected function setHtml( string $content, int|string $templateId = 0, array $additionalPlaceholders = [], bool $strict = TRUE ): static
	{
		$contentFull	= $this->wrapHtmlIntoTemplate( $content, $templateId, $additionalPlaceholders );
		$contentFull	= $this->realizePlaceholders( $contentFull, $additionalPlaceholders );
		if( $strict )
			$contentFull	= preg_replace( "/\[#.+#\]/U", "", $contentFull );			//  remove not replaced placeholders

		$this->contents[self::CONTENT_TYPE_HTML_GENERATED]	= $content;
		$this->contents[self::CONTENT_TYPE_HTML_RENDERED]	= $contentFull;
		$this->mail->addHTML( $contentFull, 'UTF-8', $this->encodingHtml );
		return $this;
	}

	/**
	 *	Sets ID of mail template to force.
	 *	Needed for preview and testing.
	 *	Set to 0 to return to detection mode.
	 *	@access		protected
	 *	@param		int|string		$templateId		Forced template ID
	 *	@return 	static
	 */
	protected function setTemplateId( int|string $templateId ): static
	{
		$this->templateId	= $templateId;
		return $this;
	}

	/**
	 *	Sets plain text body part of mail.
	 *	Applies mail template.
	 *	Realizes left placeholder by set data.
	 *	Stores given (generated) and rendered contents.
	 *	Adds rendered content as new mail part.
	 *	@access		protected
	 *	@param		string			$content		Plain text mail body to set
	 *	@param		int|string		$templateId		ID of mail template to use in favor
	 *	@param		array 			$additionalPlaceholders
	 *	@return		static
	 */
	protected function setText( string $content, int|string $templateId = '0', array $additionalPlaceholders = [] ): static
	{
		if( !$templateId && isset( $this->data['mailTemplateId' ] ) )
			$templateId	= $this->data['mailTemplateId' ];
		$contentFull	= $this->applyTemplateToText( $content, $templateId );
		$contentFull	= $this->realizePlaceholders( $contentFull, $additionalPlaceholders );
		$this->contents[self::CONTENT_TYPE_TEXT_GENERATED]	= $content;
		$this->contents[self::CONTENT_TYPE_TEXT_RENDERED]	= $contentFull;
		$this->mail->addText( $contentFull, 'UTF-8', $this->encodingText );
		return $this;
	}

	/**
	 *	Wraps, if needed, HTML into template.
	 *	Template will be detected or set by argument.
	 *	Setting templateId to 0 forces to skip wrapping at all.
	 *	Otherwise, applies template to HTML.
	 *	@param		string			$content
	 *	@param		int|string		$templateId
	 *	@param		array			$additionalPlaceholders
	 *	@return		string
	 */
	protected function wrapHtmlIntoTemplate( string $content, int|string $templateId = '0', array $additionalPlaceholders = [] ): string
	{
		if( preg_match( '/(<html>|<html |<head>)/', substr( $content, 0, 200 ) ) )		//  content already is full HTML
			return $content;
		if( isset( $this->data['mailTemplateId' ] ) )														//  override: take template ID from mail data
			$templateId	= $this->data['mailTemplateId' ];

		$contentFull	= $this->applyTemplateToHtml( $content, $templateId, $additionalPlaceholders );

		//  Fallback: use old prototype custom solution, if newer template detection failed
		if( !preg_match( '/(<html>|<html |<head>)/', $contentFull ) ){
			$page		= $this->getPage();
			$page->addBody( $contentFull );

	/*		$page->addMetaTag( 'name', 'viewport', join( ', ', [
				'width=device-width',
				'initial-scale=1.0',
				'minimum-scale=0.75',
				'maximum-scale=2.0',
				'user-scalable=yes',
			] ) );*/

			$classes	= array_merge( ['mail'], $this->bodyClasses );
			$options	= $this->env->getConfig()->getAll( 'module.ui_css_panel.', TRUE );
			if( count( $options->getAll() ) )
				$classes[]	= 'content-panel-style-'.$options->get( 'style' );
			$contentFull	= $page->build( ['class' => $classes] );
		}
		return $contentFull;
	}
}
