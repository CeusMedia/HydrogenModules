<?php

use CeusMedia\Common\Net\HTTP\Request as HttpRequest;
use CeusMedia\HydrogenFramework\Controller;

class Controller_Admin_Route extends Controller
{
	protected const SESSION_KEY_FILTER	= 'filter_admin_route';
	protected const SESSION_KEY_PAGE	= 'filter_admin_route_page';
	protected const SESSION_KEY_TOKEN	= 'admin_route_token';

	protected const FILTERS				= ['search' => '', 'status' => '', 'type' => '', 'regex' => '', 'method' => '', 'hits' => '', 'limit' => ''];

	/**	Numbers of routes per page, first is default */
	protected const LIMITS				= [20, 50, 100];

	protected HttpRequest $request;
	protected Logic_Frontend $frontend;
	protected Logic_Admin_Route $logic;
	/** @var	array<int|string,Entity_Route>	$routes */
	protected array $routes				= [];

	/**
	 *	@param		int|string		$id
	 *	@return		void
	 */
	public function activate( int|string $id ): void
	{
		$this->setStatus( $id, 1, 'successActivated' );
	}

	/**
	 *	@return		void
	 */
	public function add(): void
	{
		if( $this->request->has( 'save' ) ){
			$this->checkPost( 'add' );
			$data	= $this->getRouteDataFromRequest();
			if( $this->validate( $data ) )
				if( $this->change( fn() => $this->logic->add( $data ), 'successAdded' ) )
					$this->restartToList();
		}
		$this->addData( 'data', Entity_Route::fromArray( $this->getRouteDataFromRequest() ) );
		$this->addData( 'page', $this->getPage() );
	}

	/**
	 *	@param		int|string $id
	 *	@return		void
	 */
	public function deactivate( int|string $id ): void
	{
		$this->setStatus( $id, 0, 'successDeactivated' );
	}

	/**
	 *	@param		int|string		$id
	 *	@return		void
	 */
	public function edit( int|string $id ): void
	{
		$route	= $this->getRoute( $id );
		if( $this->request->has( 'save' ) ){
			$this->checkPost( 'edit/'.$id );
			$data	= $this->getRouteDataFromRequest();
			if( $this->validate( $data, $id ) )
				if( $this->change( fn() => $this->logic->edit( $id, $data ), 'successSaved' ) )
					$this->restartToList();
			$route	= $route->with( $data );
		}
		$this->addData( 'route', $route );
		$this->addData( 'page', $this->getPage() );
		$this->addData( 'hits', $this->logic->getHits( $this->routes )[$id] ?? NULL );
	}

	/**
	 *	Shows filtered list of routes and result of route test.
	 *	Filter and test are part of this action, so no additional access rights are needed.
	 *	@param		int|string		$page		Number of page, starting with 0
	 *	@return		void
	 */
	public function index( int|string $page = 0 ): void
	{
		$session	= $this->env->getSession();
		if( $this->request->has( 'reset' ) ){
			$session->remove( self::SESSION_KEY_FILTER );
			$this->restart( NULL, TRUE );
		}
		if( $this->request->has( 'filter' ) ){
			$session->set( self::SESSION_KEY_FILTER, array_map( $this->getText( ... ), array_combine( array_keys( self::FILTERS ), array_keys( self::FILTERS ) ) ) );
			$this->restart( NULL, TRUE );
		}
		$filters	= array_merge( self::FILTERS, (array) $session->get( self::SESSION_KEY_FILTER, [] ) );

		$test		= (object) ['address' => $this->getText( 'address' ), 'method' => 'GET', 'ajax' => 0, 'result' => NULL];
		if( $this->request->has( 'test' ) ){
			$test->ajax		= '1' === $this->getText( 'ajax' ) ? 1 : 0;
			if( in_array( $this->getText( 'method' ), Logic_Admin_Route::METHODS, TRUE ) )
				$test->method	= $this->getText( 'method' );
			try{
				$test->result	= $this->logic->test( $test->address, $test->method, (bool) $test->ajax );
			}
			catch( RuntimeException ){}																//  already noted on init
		}
		$hits		= $this->logic->getHits( $this->routes );
		$this->addData( 'hits', $hits );

		$routes		= $this->filterRoutes( $filters, $hits );
		$limit		= in_array( (int) $filters['limit'], self::LIMITS, TRUE ) ? (int) $filters['limit'] : self::LIMITS[0];
		$pages		= (int) ceil( count( $routes ) / $limit );
		if( NULL !== $test->result?->route ){														//  show page having the tested route
			$position	= array_search( (string) $test->result->route->routeId, array_map( 'strval', array_keys( $routes ) ), TRUE );
			$page		= FALSE !== $position ? intdiv( $position, $limit ) : 0;
		}
		$page		= max( 0, min( (int) $page, $pages - 1 ) );
		$session->set( self::SESSION_KEY_PAGE, $page );

		$this->addData( 'routes', array_slice( $routes, $page * $limit, $limit, TRUE ) );
		$this->addData( 'count', count( $routes ) );
		$this->addData( 'canMigrate', $this->logic->isXml() && $this->env->getAcl()->has( 'admin/route', 'migrate' ) );
		$this->addData( 'page', $page );
		$this->addData( 'pages', $pages );
		$this->addData( 'limit', $limit );
		$this->addData( 'limits', self::LIMITS );
		$this->addData( 'total', count( $this->routes ) );
		$this->addData( 'filters', $filters );
		$this->addData( 'test', $test );
		$this->addData( 'frontendUrl', $this->frontend->getUrl() );
	}

	/**
	 *	Shows what a migration from XML file to database will do and executes it on confirmation.
	 *	@return		void
	 */
	public function migrate(): void
	{
		if( !$this->logic->isXml() ){
			$this->env->getMessenger()->noteNotice( $this->getWords( 'msg' )['noticeMigrated'] );
			$this->restart( NULL, TRUE );
		}
		if( $this->request->has( 'save' ) ){
			$this->checkPost( 'migrate' );
			if( $this->change( fn() => $this->logic->migrate(), 'successMigrated' ) )
				$this->restart( NULL, TRUE );
		}
		try{
			$this->addData( 'facts', $this->logic->getMigrationFacts() );
		}
		catch( RuntimeException ){																	//  already noted on init
			$this->restart( NULL, TRUE );
		}
		$this->addData( 'page', $this->getPage() );
	}

	/**
	 *	@param		int|string		$id
	 *	@return		void
	 */
	public function remove( int|string $id ): void
	{
		$this->checkPost();
		$this->getRoute( $id );
		$this->change( fn() => $this->logic->remove( $id ), 'successRemoved' );
		$this->restartToList();
	}

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->request	= $this->env->getRequest();
		$this->frontend	= Logic_Frontend::getInstance( $this->env );
		$this->logic	= Logic_Admin_Route::getInstance( $this->env );
		try{
			$this->routes	= $this->logic->getAll();
		}
		catch( RuntimeException $e ){
			$this->noteFailure( $e );
		}
		$this->addData( 'routes', $this->routes );
		$this->addData( 'token', $this->getToken() );
	}

	/**
	 *	Executes a change and notes its result.
	 *	@param		Closure		$callback
	 *	@param		string		$successKey
	 *	@return		bool
	 */
	protected function change( Closure $callback, string $successKey ): bool
	{
		try{
			$callback();
		}
		catch( RuntimeException $e ){
			$this->noteFailure( $e );
			return FALSE;
		}
		$this->env->getMessenger()->noteSuccess( $this->getWords( 'msg' )[$successKey] );
		return TRUE;
	}

	/**
	 *	Allows changes by own forms, only.
	 *	@param		string|NULL		$uri		Where to go if request is invalid
	 *	@return		void
	 */
	protected function checkPost( ?string $uri = NULL ): void
	{
		$token	= $this->request->getFromSource( 'token', 'POST' );
		if( $this->request->getMethod()->isPost() && is_string( $token ) && hash_equals( $this->getToken(), $token ) )
			return;
		$this->env->getMessenger()->noteError( $this->getWords( 'msg' )['errorToken'] );
		$this->restart( $uri, TRUE );
	}

	/**
	 *	@param		array<string,string>			$filters
	 *	@param		array<int|string,object>|NULL	$hits
	 *	@return		array<int|string,Entity_Route>
	 */
	protected function filterRoutes( array $filters, ?array $hits ): array
	{
		return array_filter( $this->routes, static function( Entity_Route $route ) use ( $filters, $hits ): bool {
			if( NULL !== $hits && '' !== $filters['hits'] ){
				$lastHitAt	= $hits[$route->routeId]->lastHitAt;
				$isMatching	= match( $filters['hits'] ){
					'any'	=> $lastHitAt > 0,
					'never'	=> 0 === $lastHitAt,
					'year'	=> $lastHitAt < strtotime( '-1 year' ),
					default	=> TRUE,
				};
				if( !$isMatching )
					return FALSE;
			}
			$methods	= $route->getMethods();
			$type		= match( TRUE ){
				$route->code >= 400		=> 'error',
				$route->code >= 300		=> 'redirect',
				default					=> 'internal',
			};
			return ( '' === $filters['search'] || FALSE !== mb_stripos( join( "\n", [$route->source, $route->target, $route->title] ), $filters['search'], 0, 'UTF-8' ) )
				&& ( '' === $filters['status'] || $filters['status'] === (string) $route->status )
				&& ( '' === $filters['regex'] || $filters['regex'] === (string) $route->regex )
				&& ( '' === $filters['type'] || $filters['type'] === $type )
				&& ( '' === $filters['method'] || [] === $methods || in_array( $filters['method'], $methods, TRUE ) );
		} );
	}

	/**
	 *	Returns number of latest shown page of list.
	 */
	protected function getPage(): int
	{
		return (int) $this->env->getSession()->get( self::SESSION_KEY_PAGE, 0 );
	}

	protected function getRoute( int|string $id ): Entity_Route
	{
		if( !array_key_exists( $id, $this->routes ) ){
			$this->env->getMessenger()->noteError( $this->getWords( 'msg' )['errorNotFound'] );
			$this->restartToList();
		}
		return $this->routes[$id];
	}

	protected function getRouteDataFromRequest(): array
	{
		$methods	= $this->request->get( 'methods' );
		$methods	= is_array( $methods ) ? array_filter( $methods, 'is_string' ) : [];
		return [
			'status'	=> '1' === $this->getText( 'status' ) ? 1 : 0,
			'regex'		=> '1' === $this->getText( 'regex' ) ? 1 : 0,
			'code'		=> (int) $this->getText( 'code' ),
			'source'	=> $this->getText( 'source' ),
			'target'	=> $this->getText( 'target' ),
			'title'		=> $this->getText( 'title' ),
			'methods'	=> join( ', ', Entity_Route::splitMethods( join( ',', $methods ) ) ),
			'ajax'		=> '1' === $this->getText( 'ajax' ) ? 1 : 0,
		];
	}

	protected function getText( string $key ): string
	{
		$value	= $this->request->get( $key );
		return is_string( $value ) ? trim( $value ) : '';
	}

	protected function getToken(): string
	{
		$session	= $this->env->getSession();
		$token		= $session->get( self::SESSION_KEY_TOKEN );
		if( !is_string( $token ) || '' === $token ){
			$token	= bin2hex( random_bytes( 16 ) );
			$session->set( self::SESSION_KEY_TOKEN, $token );
		}
		return $token;
	}

	protected function noteFailure( RuntimeException $e ): void
	{
		$message	= htmlentities( $e->getMessage(), ENT_QUOTES, 'UTF-8' );
		$this->env->getMessenger()->noteError( sprintf( $this->getWords( 'msg' )['errorFailed'], $message ) );
	}

	/**
	 *	Returns to latest shown page of list.
	 */
	protected function restartToList(): void
	{
		$page	= $this->getPage();
		$this->restart( $page > 0 ? 'index/'.$page : NULL, TRUE );
	}

	protected function setStatus( int|string $id, int $status, string $successKey ): void
	{
		$this->checkPost();
		$data	= $this->getRoute( $id )->with( ['status' => $status] )->getData();
		if( 0 === $status || $this->validate( $data, $id ) )
			$this->change( fn() => $this->logic->edit( $id, ['status' => $status] ), $successKey );
		$this->restartToList();
	}

	protected function validate( array $data, int|string|NULL $id = NULL ): bool
	{
		try{
			$errors	= $this->logic->validate( $data, $id );
		}
		catch( RuntimeException $e ){
			$this->noteFailure( $e );
			return FALSE;
		}
		foreach( $errors as $error )
			$this->env->getMessenger()->noteError( $this->getWords( 'msg' )[$error] );
		return [] === $errors;
	}
}
