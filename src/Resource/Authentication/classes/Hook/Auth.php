<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Common\Net\HTTP\Cookie as HttpCookie;
use CeusMedia\Common\Net\HTTP\Status as HttpStatus;
use CeusMedia\HydrogenFramework\Environment\Router\Abstraction as Router;
use CeusMedia\HydrogenFramework\Hook;

class Hook_Auth extends Hook
{
	/**
	 *	Handles exceptions with code 403, not being HTTP exceptions.
	 *	@return		false|void
	 *	@throws		Exception
	 *	@see		self::onAppHttpException
	 */
	public function onAppException()
	{
		$load	= (object) $this->payload;
		if( !property_exists( $load, 'exception' ) )
			throw new Exception( 'No exception data given' );
		if( !( $load->exception instanceof Throwable ) )
			throw new Exception( 'Given exception data is not an exception object' );
		if( 403 !== $load->exception->getCode() || !$this->isLoginNeeded() )
			return FALSE;
		if( $this->env->getRequest()->isAjax() ){
			HttpStatus::sendHeader( 401 );
			exit;
		}
		static::restart( $this->env, $this->getLoginUrl() );
	}

	/**
	 *	Handles denied access if no user is logged in, for example after session has expired.
	 *	Redirects to login, carrying the requested page to return to after login.
	 *	Responds status 401 on AJAX requests, since these cannot follow to a login page.
	 *	Leaves all other HTTP errors to the default error page, including denied access of logged-in users.
	 *	@access		public
	 *	@return		bool
	 *	@throws		JsonException
	 */
	public function onAppHttpException(): bool
	{
		$exception	= $this->payload['exception'] ?? NULL;
		if( !$exception instanceof Throwable || !in_array( $exception->getCode(), [401, 403], TRUE ) )
			return FALSE;
		if( !$this->isLoginNeeded() )
			return FALSE;
		if( $this->env->getRequest()->isAjax() ){
			$this->env->getResponse()->setStatus( 401 )->setHeader( 'Content-Type', 'application/json' );
			$this->payload['content']	= json_encode( [
				'status'	=> 'error',
				'code'		=> 401,
				'message'	=> HttpStatus::getText( 401 ),
			], JSON_THROW_ON_ERROR );
			return TRUE;
		}
		static::restart( $this->env, $this->getLoginUrl() );
		return TRUE;
	}

	public function onPageApplyModules(): void
	{
		$session	= $this->env->getSession();
		$userId		= (int) $session->get( Logic_Authentication::$sessionKeyAuthUserId );			//  get ID of current user (or zero)
		if( $userId ){
			$cookie		= new HttpCookie( parse_url( $this->env->url, PHP_URL_PATH ) );
			$remember	= (bool) $cookie->get( 'auth_remember' );
			$session->set( 'isRemembered', $remember );
			$script		= vsprintf( 'Auth.init(%d, %s);', [											//  initialize Auth class with user ID
				$userId,
				json_encode( $remember ),
			] );
			$this->env->getPage()->js->addScriptOnReady( $script, 1 );								//  enlist script to be run on ready
			return;
		}
		$request	= $this->env->getRequest();
		if( str_starts_with( (string) $request->get( '__controller' ), 'auth' ) && 'login' === $request->get( '__action' ) ){
			$from	= $request->get( 'from' );
			$from	= is_string( $from ) ? $from : '';
			$script	= sprintf( 'Auth.initLogin(%s);', json_encode( $from, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE ) );
			$this->env->getPage()->js->addScriptOnReady( $script, 1 );								//  follow login within another tab
		}
	}

	/**
	 *	Provides ACL class after having synchronized the session with the current state of the logged-in user.
	 *	Synchronizing here is on purpose: if it fails, no ACL class is provided and the request is stopped.
	 *	@access		public
	 *	@return		bool
	 *	@throws		ReflectionException
	 */
	public function onEnvInitAcl(): bool
	{
		$this->syncSessionWithUser();
//		$this->payload['className']	= '\\CeusMedia\\HydrogenFramework\\Environment\\Resource\\Acl\\Database';
		$this->payload['className']	= 'Resource_Acl_Authentication';
		return TRUE;
	}

	//  --  PROTECTED  --  //

	/**
	 *	Returns relative URL of login page, carrying the requested page (including its query parameters).
	 *	The requested page is carried on GET requests, only, since others cannot be repeated after login.
	 *	@access		protected
	 *	@return		string
	 */
	protected function getLoginUrl(): string
	{
		$request	= $this->env->getRequest();
		$method		= $request->getMethod();
		if( !$method->isGet() && !$method->isHead() )
			return 'auth/login';

		$parts	= [$request->get( '__controller' ), $request->get( '__action' )];
		$parts	= array_merge( $parts, array_map( 'rawurlencode', $request->get( '__arguments' ) ?? [] ) );
		$from	= join( '/', array_filter( $parts, static fn( $part ) => '' !== (string) $part ) );

		$parameters	= array_filter(
			$request->getAllFromSource( 'GET' ),
			static fn( $key ) => !str_starts_with( (string) $key, '__' )								//  without routing
				&& !in_array( $key, [Router::$pathKey, 'login'], TRUE ),							//  and username of failed login
			ARRAY_FILTER_USE_KEY
		);
		if( [] !== $parameters )
			$from	.= '?'.http_build_query( $parameters );
		return 'auth/login?from='.rawurlencode( $from );
	}

	/**
	 *	Indicates whether access has been denied because of no user being logged in.
	 *	Pages of authentication itself are excluded to avoid redirect loops.
	 *	@access		protected
	 *	@return		bool
	 */
	protected function isLoginNeeded(): bool
	{
		if( $this->env->getSession()->get( Logic_Authentication::$sessionKeyAuthUserId ) )
			return FALSE;
		$controller	= (string) $this->env->getRequest()->get( '__controller' );
		return 'auth' !== $controller && !str_starts_with( $controller, 'auth/' );
	}

	/**
	 *	Applies changes of the logged-in user, made since login, to the current session.
	 *	Logs out users which have been disabled, banned or removed.
	 *	Updates role of user, since access control is using the role stored in session.
	 *	Unconfirmed users are kept, since guests of shop are logged in with this status.
	 *	Users of remote backends are ignored, since these are not stored in local database.
	 *	@access		protected
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function syncSessionWithUser(): void
	{
		if( !$this->env->has( 'session' ) )														//  environment has no session support
			return;
		$session	= $this->env->getSession();
		$userId		= (int) $session->get( Logic_Authentication::$sessionKeyAuthUserId );
		if( 0 === $userId )																			//  no user is logged in
			return;
		$backend	= $session->get( Logic_Authentication::$sessionKeyAuthBackend ) ?: 'Local';
		if( !in_array( $backend, ['Local', 'Oauth2'], TRUE ) )										//  user is not stored in local database
			return;

		$model		= new Model_User( $this->env );
		/** @var ?Entity_User $user */
		$user		= $model->getByIndex( 'userId', $userId );										//  read from database, not from cache
		if( NULL !== $user && (int) $user->status >= Model_User::STATUS_UNCONFIRMED ){
			if( (int) $session->get( Logic_Authentication::$sessionKeyAuthRoleId ) !== (int) $user->roleId )
				$session->set( Logic_Authentication::$sessionKeyAuthRoleId, $user->roleId );
			return;
		}
		$session->remove( Logic_Authentication::$sessionKeyAuthUserId );
		$session->remove( Logic_Authentication::$sessionKeyAuthRoleId );
		$session->remove( Logic_Authentication::$sessionKeyAuthStatus );
		$this->env->getCaptain()->callHook( 'Auth', 'clearCurrentUser', $this );
	}
}
