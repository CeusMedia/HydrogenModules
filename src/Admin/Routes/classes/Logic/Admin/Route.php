<?php

use CeusMedia\HydrogenFramework\Logic;

/**
 *	Edits, tests and migrates routes of frontend, using the sources of module Server:Router.
 */
class Logic_Admin_Route extends Logic
{
	/**	HTTP status codes to select, 200 means: handle target internally */
	public const CODES				= [
		200, 201, 202, 203, 204,
		300, 301, 302, 303, 304, 307, 308,
		400, 401, 403, 404, 409, 410, 415, 423, 429, 451, 495, 496, 497,
		501, 502, 503, 508,
	];

	/**	HTTP methods to select */
	public const METHODS			= ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

	/**	Maximum length of columns in database */
	protected const MAX_LENGTH			= 100;
	protected const MAX_LENGTH_METHODS	= 50;

	protected Logic_Frontend $frontend;
	protected Logic_Server_Router_Hit $hits;
	protected Logic_Server_Router_Source $source;

	/**
	 *	@param		array		$data		Map of status, regex, code, source, target, title, methods and ajax
	 *	@return		void
	 *	@throws		RuntimeException		if XML file is not readable or writable
	 */
	public function add( array $data ): void
	{
		$this->source->add( Entity_Route::fromArray( $data ) );
	}

	/**
	 *	@param		int|string	$id
	 *	@param		array		$data		Map of values to change
	 *	@return		void
	 *	@throws		RuntimeException		if XML file is not readable or writable
	 */
	public function edit( int|string $id, array $data ): void
	{
		$before	= $this->get( $id );
		$this->source->edit( $id, $data );
		if( NULL !== $before )
			$this->keepHits( $before, $before->with( $data ) );
	}

	/**
	 *	@param		int|string	$id
	 *	@return		Entity_Route|NULL
	 *	@throws		RuntimeException		if XML file is not readable
	 */
	public function get( int|string $id ): ?Entity_Route
	{
		return $this->getAll()[$id] ?? NULL;
	}

	/**
	 *	@return		array<int|string,Entity_Route>
	 *	@throws		RuntimeException		if XML file is not readable
	 */
	public function getAll(): array
	{
		return $this->source->getAll();
	}

	/**
	 *	Returns hits of routes.
	 *	If several routes match the same requests, the first active one has the hits.
	 *	@param		array<int|string,Entity_Route>	$routes
	 *	@return		array<int|string,object>|NULL	Map of hits by route ID or NULL if hits are not counted
	 */
	public function getHits( array $routes ): ?array
	{
		$isActive	= (string) $this->frontend->getModuleConfigValue( 'Server_Router', 'hits' );
		if( !in_array( strtolower( $isActive ), ['yes', 'true', '1'], TRUE ) )
			return NULL;
		$hits	= $this->hits->getAll();
		if( NULL === $hits )
			return NULL;
		$list	= [];
		uasort( $routes, static fn( Entity_Route $a, Entity_Route $b ): int => $b->status <=> $a->status );		//  sorting is stable
		foreach( $routes as $id => $route ){
			$key	= $route->getHitKey();
			$list[$id]	= $hits[$key] ?? (object) ['hits' => 0, 'firstHitAt' => 0, 'lastHitAt' => 0];
			unset( $hits[$key] );
		}
		return $list;
	}

	/**
	 *	Returns facts about a migration of routes from XML file to database.
	 *	@return		object		Object having routes, active, existing, existingActive and problems (list of message keys) and tooLong (list of sources)
	 *	@throws		RuntimeException		if XML file or database is not readable
	 */
	public function getMigrationFacts(): object
	{
		$isActive	= static fn( Entity_Route $route ): bool => $route->isActive();
		$routes		= $this->getAll();
		$existing	= [];
		$problems	= [];
		$tooLong	= [];
		if( !$this->frontend->hasModule( 'Resource_Database' ) )
			$problems[]	= 'problemDatabase';
		try{
			$existing	= ( new Logic_Server_Router_Source_Database( $this->env ) )->getAll();
		}
		catch( Exception ){
			$problems[]	= 'problemTable';
		}
		if( !is_writable( $this->getConfigFileName() ) )
			$problems[]	= 'problemConfig';
		foreach( $routes as $route )
			if( max( array_map( static fn( string $text ): int => mb_strlen( $text, 'UTF-8' ), [$route->source, $route->target, $route->title] ) ) > self::MAX_LENGTH
				|| strlen( $route->methods ) > self::MAX_LENGTH_METHODS )
				$tooLong[]	= $route->source;
		if( [] !== $tooLong )
			$problems[]	= 'problemLength';
		return (object) [
			'routes'			=> count( $routes ),
			'active'			=> count( array_filter( $routes, $isActive ) ),
			'existing'			=> count( $existing ),
			'existingActive'	=> count( array_filter( $existing, $isActive ) ),
			'problems'			=> $problems,
			'tooLong'			=> $tooLong,
		];
	}

	public function isXml(): bool
	{
		return $this->source instanceof Logic_Server_Router_Source_Xml;
	}

	/**
	 *	Copies all routes from XML file to database and lets the frontend use the database.
	 *	Afterwards, the frontend behaves as before: Order is kept and active routes, already being in database, get inactive.
	 *	The XML file is kept. Nothing is changed if anything fails.
	 *	@return		int			Number of migrated routes
	 *	@throws		RuntimeException		if migration is not possible or failed
	 */
	public function migrate(): int
	{
		if( !$this->isXml() || [] !== $this->getMigrationFacts()->problems )
			throw new RuntimeException( 'Migration is not possible' );

		$routes		= $this->getAll();
		$contents	= array_map( static fn( Entity_Route $route ): array => $route->getData(), $routes );
		$fileName	= $this->getConfigFileName();
		$config		= (string) file_get_contents( $fileName );
		$target		= new Logic_Server_Router_Source_Database( $this->env );
		$database	= $this->env->getDatabase();
		$database->beginTransaction();
		try{
			foreach( $target->getAll() as $id => $route ){
				if( in_array( $route->getData(), $contents, TRUE ) )								//  left by a former migration
					$target->remove( $id );
				else if( $route->isActive() )
					$target->edit( $id, ['status' => 0] );
			}
			foreach( $routes as $route )
				$target->add( $route );
			$this->setSource( $fileName, $config, 'Database' );
			$database->commit();
		}
		catch( Throwable $e ){
			$database->rollBack();
			if( $config !== (string) @file_get_contents( $fileName ) )
				@file_put_contents( $fileName, $config, LOCK_EX );
			throw new RuntimeException( $e->getMessage(), 0, $e );
		}
		return count( $routes );
	}

	/**
	 *	@param		int|string	$id
	 *	@return		void
	 *	@throws		RuntimeException		if XML file is not readable or writable
	 */
	public function remove( int|string $id ): void
	{
		$before	= $this->get( $id );
		$this->source->remove( $id );
		if( NULL !== $before && !$this->isHitKeyUsed( $before->getHitKey() ) )
			$this->hits->remove( $before->getHitKey() );
	}

	/**
	 *	Finds the active route for an address, using the same logic as the router of the frontend.
	 *	@param		string		$address		Path or complete URL, may have a query string
	 *	@param		string		$method
	 *	@param		bool		$isAjax
	 *	@return		object		Object having path, route (or NULL), target and isFile
	 *	@throws		RuntimeException		if XML file is not readable
	 */
	public function test( string $address, string $method, bool $isAjax ): object
	{
		$baseUrl	= (string) $this->frontend->getUrl();
		$address	= explode( '#', trim( $address ), 2 )[0];
		if( '' !== $baseUrl && 0 === stripos( $address.'/', $baseUrl ) )
			$address	= (string) substr( $address, strlen( $baseUrl ) );
		else
			$address	= (string) preg_replace( '@^https?://[^/?]*@i', '', $address );
		[$path, $query]	= array_pad( explode( '?', $address, 2 ), 2, '' );
		$path	= rawurldecode( (string) preg_replace( '@^/@', '', $path ) );

		$router	= Logic_Server_Router::getInstance( $this->env );
		$route	= $router->findRoute( $this->source->getAll( TRUE ), $path, $method, $isAjax );
		$target	= '';
		if( NULL !== $route && $route->code < 300 )
			$target	= $router->getTarget( $route, $path );
		else if( NULL !== $route && $route->code < 400 )
			$target	= $router->getRedirectUrl( $route, $path, $baseUrl, $query );

		$isLocal	= '' !== $path && !str_contains( $path, "\0" ) && !in_array( '..', explode( '/', $path ), TRUE );
		return (object) [
			'path'		=> $path,
			'route'		=> $route,
			'target'	=> $target,
			'isFile'	=> $isLocal && file_exists( $this->frontend->getPath().$path ),
		];
	}

	/**
	 *	Checks route data and returns keys of error messages.
	 *	@param		array				$data		Map of status, regex, code, source, target, title, methods and ajax
	 *	@param		int|string|NULL		$id			ID of route to change, if existing
	 *	@return		array<string>
	 *	@throws		RuntimeException	if XML file is not readable
	 */
	public function validate( array $data, int|string|NULL $id = NULL ): array
	{
		$errors		= [];
		$current	= NULL !== $id ? $this->get( $id ) : NULL;
		foreach( ['source', 'target', 'title'] as $key ){
			if( 1 !== preg_match( '/^[^\x00-\x1F\x7F]*$/Du', $data[$key] ) )
				$errors[]	= 'errorCharacters';
			else if( !$this->isXml() && mb_strlen( $data[$key], 'UTF-8' ) > self::MAX_LENGTH )
				$errors[]	= 'errorLength';
		}
		if( !in_array( $data['code'], self::CODES, TRUE ) && $data['code'] !== $current?->code )
			$errors[]	= 'errorCode';
		if( $data['regex'] && FALSE === @preg_match( $data['source'], '' ) )
			$errors[]	= 'errorRegex';
		$route			= Entity_Route::fromArray( $data );
		$knownMethods	= array_merge( self::METHODS, $current?->getMethods() ?? [] );
		if( [] !== array_diff( $route->getMethods(), $knownMethods ) )
			$errors[]	= 'errorMethod';
		if( $route->isActive() )
			foreach( $this->source->getAll( TRUE ) as $other )
				if( (string) $other->routeId !== (string) $id && $other->getHitKey() === $route->getHitKey() )
					$errors[]	= 'errorDuplicate';
		return array_values( array_unique( $errors ) );
	}

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->frontend	= Logic_Frontend::getInstance( $this->env );
		$this->hits		= Logic_Server_Router_Hit::getInstance( $this->env );
		$source			= (string) $this->frontend->getModuleConfigValue( 'Server_Router', 'source' );
		$this->source	= match( strtolower( $source ) ){
			'database'	=> new Logic_Server_Router_Source_Database( $this->env ),
			default		=> new Logic_Server_Router_Source_Xml( $this->frontend->getPath().Logic_Server_Router_Source_Xml::FILE_NAME ),
		};
	}

	/**
	 *	Returns name of file, having the configuration of the router within the frontend.
	 */
	protected function getConfigFileName(): string
	{
		return $this->frontend->getPath().'config/modules/Server_Router.xml';
	}

	protected function isHitKeyUsed( string $key ): bool
	{
		foreach( $this->getAll() as $route )
			if( $key === $route->getHitKey() )
				return TRUE;
		return FALSE;
	}

	/**
	 *	Keeps hits if methods or AJAX have been changed. A route having another source starts anew.
	 */
	protected function keepHits( Entity_Route $before, Entity_Route $after ): void
	{
		$oldKey	= $before->getHitKey();
		if( $oldKey === $after->getHitKey() || $this->isHitKeyUsed( $oldKey ) )
			return;
		if( $before->source === $after->source && $before->regex === $after->regex )
			$this->hits->move( $oldKey, $after->getHitKey() );
		else
			$this->hits->remove( $oldKey );
	}

	/**
	 *	Sets source of routes in configuration of frontend.
	 *	@throws		RuntimeException		if configuration could not be changed
	 */
	protected function setSource( string $fileName, string $config, string $source ): void
	{
		$document	= new DOMDocument();
		$isChanged	= FALSE;
		if( $document->loadXML( $config, LIBXML_NONET ) )
			foreach( $document->getElementsByTagName( 'config' ) as $node )
				if( 'source' === $node->getAttribute( 'name' ) ){
					$node->textContent	= $source;
					$isChanged	= TRUE;
				}
		$xml	= (string) $document->saveXML();
		if( !$isChanged || strlen( $xml ) !== @file_put_contents( $fileName, $xml, LOCK_EX ) )
			throw new RuntimeException( 'Config file is not writable: '.$fileName );

		$cacheFile	= $this->frontend->getPath().'config/modules.cache.serial';					//  otherwise the frontend would not notice the change
		if( file_exists( $cacheFile ) && !@unlink( $cacheFile ) )
			throw new RuntimeException( 'Module cache is not removable: '.$cacheFile );
	}
}
