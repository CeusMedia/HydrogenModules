<?php

use CeusMedia\Common\Net\HTTP\Status as HttpStatus;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\Hook;

class Hook_Server_Router extends Hook
{
	/**
	 *	Applies the first active route matching the requested path, method and request type.
	 *	Routes not matching by method or request type are skipped, so later routes can match.
	 *	@param		Environment		$env
	 *	@param		object			$context
	 *	@param		object			$module
	 *	@param		array			$payload
	 *	@return		void
	 */
	public static function onAppDispatch( Environment $env, object $context, object $module, array & $payload )
	{
		$request		= $env->getRequest();

		//  @todo	use H_REQUEST_PATH_KEY, possible set in .htaccess or webserver vhost env
		$path			= (string) $request->get( '__path' );
		$requestMethod	= strtoupper( (string) $request->getMethod() );
		$requestIsAjax	= $request->isAjax();

		try{
			if( !( $list = static::readRoutes( $env ) ) )
				return;
		}
		catch( Exception $e ){
			$env->getMessenger()->noteFailure( $e->getMessage() );
			return;
		}

		$logic	= Logic_Server_Router::getInstance( $env );
		$route	= $logic->findRoute( $list, $path, $requestMethod, $requestIsAjax );
		if( NULL === $route )
			return;
		Logic_Server_Router_Hit::getInstance( $env )->count( $route );

		$code	= (int) $route->code;
		if( $code >= 400 ){
			HttpStatus::sendHeader( $code );
			$heading	= $code.' '.HttpStatus::getText( $code );
			print( HtmlTag::create( 'h1', $heading ) );
			exit;
		}
		if( $code >= 300 ){
			$query	= explode( '?', (string) getEnv( 'REQUEST_URI' ), 2 )[1] ?? '';
			self::restart( $env, $logic->getRedirectUrl( $route, $path, $env->url, $query ), $code, TRUE );
		}
		static::dispatchInternally( $env, $logic->getTarget( $route, $path ) );
	}

	/**
	 *	Lets the application handle another path, without the client noticing.
	 *	The target is resolved by the router of the environment, like a requested path.
	 *	@param		Environment		$env
	 *	@param		string			$target
	 *	@return		void
	 */
	protected static function dispatchInternally( Environment $env, string $target ): void
	{
		$request	= $env->getRequest();
		[$target, $query]	= array_pad( explode( '?', $target, 2 ), 2, '' );
		parse_str( $query, $parameters );
		foreach( $parameters as $key => $value )
			$request->set( (string) $key, $value );

		$request->set( '__path', $target );
		if( '' === trim( $target ) ){
			self::redirect( $env, '' );
			return;
		}
		$_GET['__path']	= $target;													//  router reads path from GET source, which is bound to this variable
		$env->getRouter()->parseFromRequest();
	}

	/**
	 *	Indicates whether this application is the administration of another one, sharing its database.
	 *	@param		Environment		$env
	 *	@return		bool
	 */
	protected static function isBackend( Environment $env ): bool
	{
		$path	= (string) $env->getConfig()->get( 'module.resource_frontend.path' );
		if( '' === trim( $path ) )
			return FALSE;
		$path	= str_starts_with( $path, '/' ) ? $path : $env->uri.$path;
		return realpath( $path ) !== realpath( $env->uri );
	}

	/**
	 *	@param		Environment		$env
	 *	@return		array<int|string,Entity_Route>		Map of active routes
	 *	@throws		RangeException		if type of source is not supported
	 *	@throws		RuntimeException	if source is not readable
	 */
	protected static function readRoutes( Environment $env ): array
	{
		$sourceType	= strtolower( (string) $env->getConfig()->get( 'module.server_router.source' ) );
		if( 'database' === $sourceType && static::isBackend( $env ) )							//  routes in database are those of the frontend
			return [];
		$source		= match( $sourceType ){
			'xml'		=> new Logic_Server_Router_Source_Xml(),
			'database'	=> new Logic_Server_Router_Source_Database( $env ),
			default		=> throw new RangeException( 'Unsupported route source type: '.$sourceType ),
		};
		return $source->getAll( TRUE );
	}
}
