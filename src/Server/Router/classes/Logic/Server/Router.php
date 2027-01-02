<?php

use CeusMedia\HydrogenFramework\Logic;

/**
 *	Finds the route to apply on a request and resolves its target.
 *	Used by the hook, handling requests, and by the editor of module Admin:Routes, testing routes.
 */
class Logic_Server_Router extends Logic
{
	/**
	 *	Returns the first route matching the requested path, method and request type.
	 *	Routes not matching by method or request type are skipped, so later routes can match.
	 *	@param		array<Entity_Route>	$routes		List of active routes
	 *	@param		string			$path
	 *	@param		string			$method
	 *	@param		bool			$isAjax
	 *	@return		Entity_Route|NULL
	 */
	public function findRoute( array $routes, string $path, string $method = 'GET', bool $isAjax = FALSE ): ?Entity_Route
	{
		foreach( $routes as $route )
			if( $this->isMatchingRoute( $route, $path, $method, $isAjax ) )
				return $route;
		return NULL;
	}

	/**
	 *	Returns configured source of routes of this application.
	 *	@return		Logic_Server_Router_Source|NULL		NULL if routes in database are those of another application
	 *	@throws		RangeException		if type of source is not supported
	 */
	public function getSource(): ?Logic_Server_Router_Source
	{
		$sourceType	= strtolower( (string) $this->env->getConfig()->get( 'module.server_router.source' ) );
		if( 'database' === $sourceType && $this->isBackend() )									//  routes in database are those of the frontend
			return NULL;
		return match( $sourceType ){
			'xml'		=> new Logic_Server_Router_Source_Xml(),
			'database'	=> new Logic_Server_Router_Source_Database( $this->env ),
			default		=> throw new RangeException( 'Unsupported route source type: '.$sourceType ),
		};
	}

	/**
	 *	Returns target of route, having placeholders of regular expression replaced.
	 *	@param		Entity_Route	$route
	 *	@param		string		$path
	 *	@return		string
	 */
	public function getTarget( Entity_Route $route, string $path ): string
	{
		if( !$route->regex )
			return (string) $route->target;
		return (string) preg_replace( $route->source, (string) $route->target, $path );
	}

	/**
	 *	Returns URL to redirect to.
	 *	Parameters defined by the target are last and by this have priority.
	 *	@param		Entity_Route	$route
	 *	@param		string		$path
	 *	@param		string		$baseUrl
	 *	@param		string		$query			Query string of request
	 *	@return		string
	 */
	public function getRedirectUrl( Entity_Route $route, string $path, string $baseUrl, string $query = '' ): string
	{
		$url	= $this->getTarget( $route, $path );
		//  decide by configured target, not by replaced target, to not allow visitors to inject a foreign host
		if( 1 !== preg_match( '@^https?://@i', (string) $route->target ) )
			$url	= $baseUrl.$url;
		if( '' !== $query ){
			[$url, $fragment]		= array_pad( explode( '#', $url, 2 ), 2, NULL );
			[$url, $targetQuery]	= array_pad( explode( '?', $url, 2 ), 2, '' );
			if( '' !== $targetQuery )
				$query	.= '&'.$targetQuery;
			$url	.= '?'.$query.( NULL !== $fragment ? '#'.$fragment : '' );
		}
		return $this->encodeUrl( $url );
	}

	/**
	 *	Encodes characters not allowed within URLs, keeping already encoded ones.
	 *	@param		string		$url
	 *	@return		string
	 */
	protected function encodeUrl( string $url ): string
	{
		return (string) preg_replace_callback(
			'/%(?![0-9a-f]{2})|[^a-z0-9\-._~!$&()*+,;=:@\/?#%\[\]]/i',
			static fn( array $matches ): string => rawurlencode( $matches[0] ),
			$url
		);
	}

	/**
	 *	Indicates whether this application is the administration of another one, sharing its database.
	 *	@return		bool
	 */
	protected function isBackend(): bool
	{
		$path	= (string) $this->env->getConfig()->get( 'module.resource_frontend.path' );
		if( '' === trim( $path ) )
			return FALSE;
		$path	= str_starts_with( $path, '/' ) ? $path : $this->env->uri.$path;
		return realpath( $path ) !== realpath( $this->env->uri );
	}

	/**
	 *	Indicates whether a route is to be applied on request.
	 *	@param		Entity_Route	$route
	 *	@param		string		$path
	 *	@param		string		$method
	 *	@param		bool		$isAjax
	 *	@return		bool
	 */
	protected function isMatchingRoute( Entity_Route $route, string $path, string $method, bool $isAjax ): bool
	{
		if( !$route->acceptsRequest( $method, $isAjax ) )
			return FALSE;
		if( !$route->regex )
			return $route->source === $path;

		$match	= @preg_match( $route->source, $path );
		if( FALSE === $match )
			$this->env->getLog()?->log( 'error', 'Server:Router: Invalid regular expression: '.$route->source );
		return 1 === $match;
	}
}
