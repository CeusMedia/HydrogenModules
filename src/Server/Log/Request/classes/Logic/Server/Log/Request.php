<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Common\Alg\ID;
use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\Net\HTTP\Cookie as HttpCookie;
use CeusMedia\Common\Net\HTTP\Header\Field as HeaderField;
use CeusMedia\Common\Net\HTTP\PartitionSession as HttpPartitionSession;
use CeusMedia\Common\Net\HTTP\Request as HttpRequest;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition as ModuleDefinition;
use CeusMedia\HydrogenFramework\Logic\Shared as SharedLogic;

class Logic_Server_Log_Request extends SharedLogic
{
	protected Model_Log_Request $model;
	protected ModuleDefinition $module;
	protected Logic_Server_Log_Request_Masker $masker;
	protected bool $isActive					= FALSE;
	protected int|string|NULL $currentRequestId	= NULL;

	/**
	 *	@param		string|NULL								$method
	 *	@param		DateInterval|DateTime|int|string|NULL	$since
	 *	@param		DateInterval|DateTime|int|string|NULL	$until
	 *	@return		int
	 *	@throws		DateInvalidOperationException
	 */
	public function countRequestsOfCurrentIpToCurrentRequest( ?string $method = NULL, DateInterval|DateTime|int|string|NULL $since = NULL, DateInterval|DateTime|int|string|NULL $until = NULL ): int
	{
		$path	= $this->env->getRequest()->get( 'path' );
		$ip		= $_SERVER['REMOTE_ADDR'];
		return $this->countRequestsOfIp( $ip, $method, $path, $since, $until );
	}

	/**
	 *	@param		DateInterval|DateTime|int|string|NULL	$since
	 *	@param		DateInterval|DateTime|int|string|NULL	$until
	 *	@return		int
	 *	@throws		DateInvalidOperationException
	 */
	public function countRequestsInInterval( DateInterval|DateTime|int|string|NULL $since = NULL, DateInterval|DateTime|int|string|NULL $until = NULL ): int
	{
		if( NULL === $since && NULL === $until )
			return 0;

		if( NULL !== $since && NULL !== $until )
			$timestamp	= vsprintf( '>< %s %s', [
				$this->convertSomeDateInputsToDateTime( $since )->format( 'Y-m-d H:i:s' ),
				$this->convertSomeDateInputsToDateTime( $until )->format( 'Y-m-d H:i:s' ),
			] );
		else if( NULL !== $since )
			$timestamp	= '>= '.$this->convertSomeDateInputsToDateTime( $since )
				->format( 'Y-m-d H:i:s' );
		else
			$timestamp	= '<= '.$this->convertSomeDateInputsToDateTime( $until )
				->format( 'Y-m-d H:i:s' );
		return $this->model->count( ['timestamp' => $timestamp] );
	}

	/**
	 *	@param		string			$ip
	 *	@param		string|NULL		$method
	 *	@param		string|NULL		$path
	 *	@param		DateInterval|DateTime|int|string|NULL	$since
	 *	@param		DateInterval|DateTime|int|string|NULL 	$until
	 *	@return		int
	 *	@throws		DateInvalidOperationException
	 */
	public function countRequestsOfIp( string $ip, ?string $method = NULL, ?string $path = NULL, DateInterval|DateTime|int|string|NULL $since = NULL, DateInterval|DateTime|int|string|NULL $until = NULL ): int
	{
		$indices	= ['ip'	=> $ip];
		if( NULL !== $method )
			$indices['method']	= strtoupper( $method );
		if( NULL !== $path ){
			if( !str_starts_with( $path, '/' ) )
				$path	= '/'.$path;
			$indices['url']	= $path.'%';
		}
		if( NULL === $since && NULL === $until )
			return $this->model->countFast( $indices );

		if( NULL !== $since && NULL !== $until )
			$indices['timestamp']	= vsprintf( '>< %s %s', [
				$this->convertSomeDateInputsToDateTime( $since )->format( 'Y-m-d H:i:s.u' ),
				$this->convertSomeDateInputsToDateTime( $until )->format( 'Y-m-d H:i:s.u' ),
			] );
		else if( NULL !== $since )
			$indices['timestamp']	= '>= '.$this->convertSomeDateInputsToDateTime( $since )
				->format( 'Y-m-d H:i:s.u' );
		else if( NULL !== $until )
			$indices['timestamp']	= '<= '.$this->convertSomeDateInputsToDateTime( $until )
				->format( 'Y-m-d H:i:s.u' );

		return $this->model->count( $indices );
	}

	/**
	 *	Returns logged request by ID.
	 *	@return		Entity_Log_Request|NULL
	 */
	public function get( int|string $requestId ) : ?Entity_Log_Request
	{
		/** @var ?Entity_Log_Request $request */
		$request	= $this->model->get( $requestId );
		return $request;
	}

	/**
	 *	Returns ID of logged request, if and after logCurrentRequest has been called.
	 *	@return		string|NULL
	 */
	public function getCurrentRequestId() : ?string
	{
		return $this->currentRequestId;
	}

	/**
	 *	Returns value of module configuration or default, if module has not been updated in app, yet.
	 *	@param		string		$key
	 *	@param		string		$default
	 *	@return		string
	 */
	public function getConfigValue( string $key, string $default = '' ): string
	{
		if( !isset( $this->module->config[$key] ) )
			return $default;
		return (string) $this->module->config[$key]->value;
	}

	/**
	 *	Removes logged requests older than given date from database, in steps to avoid long table locks.
	 *	@param		DateTimeInterface	$threshold
	 *	@param		int					$stepSize		Number of entries to remove at once
	 *	@return		int					Number of removed entries
	 */
	public function removeOlderThan( DateTimeInterface $threshold, int $stepSize = 1000 ): int
	{
		$database	= $this->env->getDatabase();
		$query		= sprintf(
			'DELETE FROM `%s` WHERE `timestamp` < %s ORDER BY `timestamp` LIMIT %d',
			$this->model->getName(),
			$database->quote( $threshold->format( 'Y-m-d H:i:s.u' ) ),
			max( 1, $stepSize )
		);
		$count	= 0;
		do{
			$removed	= (int) $database->exec( $query );
			$count		+= $removed;
		}
		while( 0 !== $removed );
		return $count;
	}

	/**
	 *	Tries to import file log entries to database.
	 *	@return		int
	 */
	public function importFromFileToDatabase(): int
	{
		$fileName	= $this->module->config['file']->value;
		$filePath	= $this->env->getConfig()->get( 'path.logs' ).$fileName;
		$counter	= 0;
		$requests	= [];
		if( file_exists( $filePath ) ){
			foreach( FileReader::loadArray( $filePath ) as $line ){
				if( '' === trim( $line ) )
					continue;
				list( $id, $data )	= explode( ' ', $line, 2 );
				if( str_starts_with( $id, '@' ) ){							//  response on a request
					$id	= substr( $id, 1 );
					if( !array_key_exists( $id, $requests ) )
						continue;
					$this->model->edit( $requests[$id], json_decode( $data ), FALSE );
				}
				else{																//  request itself
					$requestId	= $this->model->add( Entity_Log_Request::fromArray( json_decode( $data, TRUE ) ) );
					$requests[$id]	= $requestId;
					$counter++;
				}
			}
			@unlink( $filePath );
		}
		return $counter;
	}

	/**
	 *	@return		void
	 */
	public function logCurrentRequest(): void
	{
		if( NULL !== $this->currentRequestId )
			return;

		$data	= $this->collectData();
		$this->currentRequestId = match( $this->module->config['saveTo']->value ){
			'file'	=> $this->logRequestEntityToFile( $data ),
			default	=> $this->model->add( $data ),
		};
	}

	/**
	 *	@param		int			$status
	 *	@param		string		$mimeType
	 *	@param		string		$content
	 *	@return		void
	 */
	public function logCurrentResponse( int $status, string $mimeType, string $content ): void
	{
		if( NULL === $this->currentRequestId )
			return;

		$data	= [
			'responseCode'		=> $status,
			'responseTime'		=> $this->env->getRuntime()->get(),
			'responseType'		=> $mimeType,
			'responseContent'	=> str_contains( $mimeType, 'json' ) ? $this->masker->maskContent( $content ) : $content,
		];

		switch( $this->module->config['saveTo']->value ){
			case 'file':
				$this->logResponseToFile( $data );
				break;
			case 'database':
			default:
				$this->model->edit( $this->currentRequestId, $data, FALSE );
				break;
		}
	}

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->model	= new Model_Log_Request( $this->env );
		$this->module	= $this->env->getModules()->get( 'Server_Log_Request' );
		$this->isActive	= $this->module->config['active']->value;
		$this->masker	= new Logic_Server_Log_Request_Masker(
			$this->getConfigValue( 'mask.keys', Logic_Server_Log_Request_Masker::DEFAULT_KEYS ),
			$this->getConfigValue( 'mask.headers', Logic_Server_Log_Request_Masker::DEFAULT_HEADERS ),
			$this->getConfigValue( 'mask.session.except', Logic_Server_Log_Request_Masker::DEFAULT_SESSION )
		);
	}

	/**
	 *	Collects data of current request, having sensitive values masked.
	 *	@return		Entity_Log_Request
	 */
	protected function collectData(): Entity_Log_Request
	{
		$ip				= '';
		$sessionId		= '';
		$method			= 'CLI';
		$url			= NULL;
		$cookieData		= NULL;
		$sessionData	= NULL;
		$headers		= NULL;

		if( !CeusMedia\Common\Env::isCli() ){
			$ip			= getenv( 'REMOTE_ADDR' );
			/** @var HttpPartitionSession $session */
			$session	= $this->env->getSession();
			if( $session instanceof HttpPartitionSession )
				$sessionId	= $session->getSessionID();
			$sessionData	= $session->getAll();
			$method		= getenv( 'REQUEST_METHOD' );
			$url		= substr( $this->masker->maskUrl( getenv( 'REQUEST_URI' ) ?: '' ), 0, 255 );
			if( $this->env->has( 'cookie' ) ){
				/** @var HttpCookie $cookie */
				$cookie		= $this->env->get( 'cookie' );
				$cookieData	= $cookie->getAll();
			}
			$headers	= [];
			if( $this->env->getRequest() instanceof HttpRequest )
				$headers	= array_map( static function( HeaderField $field ){
					return $field->toString();
				}, $this->env->getRequest()->getHeaders()->getFields() );
		}

		$date		= new DateTime( 'now' );

		return Entity_Log_Request::fromArray( [
			'ip'		=> $ip,
			'sessionId'	=> $this->masker->maskSessionId( $sessionId ),
			'method'	=> $method,
			'url'		=> $url,
			'request'	=> json_encode( $this->masker->maskArray( $this->env->getRequest()->getAll() ) ),
			'session'	=> json_encode( NULL === $sessionData ? NULL : $this->masker->maskSession( $sessionData ) ),
			'cookie'	=> json_encode( NULL === $cookieData ? NULL : $this->masker->maskAll( $cookieData ) ),
			'headers'	=> json_encode( NULL === $headers ? NULL : $this->masker->maskHeaders( $headers ) ),
			'referer'	=> $this->masker->maskUrl( $_SERVER['HTTP_REFERER'] ?? '' ),
			'userAgent'	=> $_SERVER['HTTP_USER_AGENT'] ?? '',
			'body'		=> $this->masker->maskContent( file_get_contents( "php://input" ) ?: NULL ),
			'timestamp'	=> $date->format( 'Y-m-d H:i:s.u' ),
		] );
	}

	/**
	 *	@param		DateInterval|DateTime|int|string		$input
	 *	@return		DateTime
	 *	@throws		DateInvalidOperationException
	 */
	protected function convertSomeDateInputsToDateTime( DateInterval|DateTime|int|string $input ): DateTime
	{
		if( $input instanceof DateInterval ){
			$date	= new DateTime( 'now' );
			return $date->sub( $input );
		}
		else if( is_string( $input ) ){
			if( str_starts_with( $input, 'P' ) )
				return $this->convertSomeDateInputsToDateTime( new DateInterval( $input ) );
			$date	= new DateTime( 'now' );
			return $date->modify( '-'.$input );
		}
		else if( is_int( $input ) ){
			if( $input < 100 * 24 * 60 * 60 )
				return $this->convertSomeDateInputsToDateTime( $input.' seconds' );
			$date	= new DateTime( 'now' );
			$date->setTimestamp( $input );
			return $date;
		}
		/** @var DateTime $input */
		return $input;
	}

	/**
	 *	Stores collected request entity to log file.
	 *	This is for lazy mode, which is not recommended ATM, but faster on production.
	 *	@param		Entity_Log_Request		$request
	 *	@return		string
	 */
	protected function logRequestEntityToFile( Entity_Log_Request $request ): string
	{
		$fileName	= $this->module->config['file']->value;
		$filePath	= $this->env->getConfig()->get( 'path.logs' ).$fileName;
		$id			= ID::uuid();
		error_log( $id.' '.json_encode( $request->toArray() ).PHP_EOL, 3, $filePath );
		return $id;
	}

	/**
	 *	@param		array		$data
	 *	@return		void
	 */
	protected function logResponseToFile( array $data ): void
	{
		$fileName	= $this->module->config['file']->value;
		$filePath	= $this->env->getConfig()->get( 'path.logs' ).$fileName;
		error_log( '@'.$this->currentRequestId.' '.json_encode( $data ).PHP_EOL, 3, $filePath );
	}
}
