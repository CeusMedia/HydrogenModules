<?php /** @noinspection PhpMultipleClassDeclarationsInspection */
declare(strict_types=1);

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\Net\HTTP\Request as HttpRequest;
use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger as MessengerResource;

/**
 *	Dashboard, list and view of logged requests.
 */
class Controller_Admin_Log_Request extends Controller
{
	/** @var	string[]	FILTERS		Names of list filters */
	protected const FILTERS		= ['url', 'status', 'method', 'ip', 'sessionId', 'time', 'from', 'until'];

	protected const LIMITS		= [20, 50, 100, 200];

	protected const RANGE_DEFAULT	= '7d';

	protected Logic_Admin_Log_Request $logic;

	protected MessengerResource $messenger;

	protected HttpRequest $request;

	protected Dictionary $session;

	protected string $filterPrefix		= 'filter_admin_log_request_';

	/**
	 *	Sets list filters, all others are removed. So, links can lead to a prepared search.
	 *	@param		string|bool|NULL	$reset
	 *	@return		void
	 */
	public function filter( string|bool|NULL $reset = NULL ): void
	{
		foreach( self::FILTERS as $key ){
			$value	= $reset ? '' : $this->request->get( $key, '' );
			$this->session->set( $this->filterPrefix.$key, is_scalar( $value ) ? trim( (string) $value ) : '' );
		}
		$limit	= (int) $this->request->get( 'limit', 0 );
		if( in_array( $limit, self::LIMITS, TRUE ) )
			$this->session->set( $this->filterPrefix.'limit', $limit );
		$this->session->remove( $this->filterPrefix.'page' );
		$this->restart( 'list', TRUE );
	}

	/**
	 *	Dashboard.
	 *	@param		?string		$range		Key of period: 1d, 7d, 1m, 3m, 6m, 12m
	 *	@return		void
	 */
	public function index( ?string $range = NULL ): void
	{
		$range	??= (string) $this->session->get( $this->filterPrefix.'range', self::RANGE_DEFAULT );
		if( !array_key_exists( $range, Logic_Admin_Log_Request::RANGES ) )
			$range	= self::RANGE_DEFAULT;
		$this->session->set( $this->filterPrefix.'range', $range );

		$this->logic->aggregate();
		$statistics	= $this->logic->getStatistics( $range );
		$this->addData( 'range', $range );
		$this->addData( 'ranges', array_keys( Logic_Admin_Log_Request::RANGES ) );
		$this->addData( 'statistics', $statistics );
		$this->addData( 'topLists', $this->logic->getTopLists( $statistics->from ) );
		$this->addData( 'canList', $this->canList() );
	}

	/**
	 *	Searchable list of requests.
	 *	@param		string|int		$page
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function list( string|int $page = 0 ): void
	{
		$filters	= [];
		foreach( self::FILTERS as $key )
			$filters[$key]	= (string) $this->session->get( $this->filterPrefix.$key, '' );

		$limit	= (int) $this->session->get( $this->filterPrefix.'limit', self::LIMITS[0] );
		$total	= $this->logic->countRequests( $filters );
		$pages	= (int) ceil( $total / $limit );
		$page	= max( 0, min( (int) $page, $pages - 1 ) );
		$this->session->set( $this->filterPrefix.'page', $page );

		$requests	= $this->logic->getRequests( $filters, $page * $limit, $limit );
		$this->addData( 'requests', $requests );
		$this->addData( 'users', $this->getUserNames( $requests ) );
		$this->addData( 'filters', $filters );
		$this->addData( 'methods', $this->logic->getMethods() );
		$this->addData( 'limits', self::LIMITS );
		$this->addData( 'limit', $limit );
		$this->addData( 'page', $page );
		$this->addData( 'pages', $pages );
		$this->addData( 'total', $total );
		$this->addData( 'canView', $this->env->getAcl()->has( 'admin/log/request', 'view' ) );
	}

	/**
	 *	Details of a request. Sensitive values are masked again, since entries could have been logged without masking.
	 *	@param		string|int		$requestId
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function view( string|int $requestId = 0 ): void
	{
		$entry	= Logic_Server_Log_Request::getInstance( $this->env )->get( (int) $requestId );
		if( NULL === $entry ){
			$this->messenger->noteError( $this->getWords( 'msg' )['errorInvalidId'] );
			$this->restart( 'list', TRUE );
			return;
		}
		$masker		= new Logic_Server_Log_Request_Masker();
		$decode		= static function( ?string $json ): array{
			$data	= json_decode( $json ?? '', TRUE );
			return is_array( $data ) ? $data : [];
		};
		$session	= $decode( $entry->session );
		$content	= $entry->responseContent ?? '';
		if( str_contains( $entry->responseType ?? '', 'json' ) )
			$content	= $masker->maskContent( $content );

		$this->addData( 'entry', $entry );
		$this->addData( 'url', $masker->maskUrl( $entry->url ?? '' ) );
		$this->addData( 'parameters', $masker->maskArray( $decode( $entry->request ) ) );
		$this->addData( 'sessionData', $masker->maskSession( $session ) );
		$this->addData( 'cookies', $masker->maskAll( $decode( $entry->cookie ) ) );
		$this->addData( 'headers', $masker->maskHeaders( array_filter( $decode( $entry->headers ), 'is_string' ) ) );
		$this->addData( 'body', $masker->maskContent( $entry->body ) ?? '' );
		$this->addData( 'content', $content ?? '' );
		$this->addData( 'user', current( $this->getUserNames( [$entry] ) ) ?: NULL );
		$this->addData( 'page', (int) $this->session->get( $this->filterPrefix.'page', 0 ) );
		$this->addData( 'canList', $this->canList() );
	}

	//  --  PROTECTED  --  //

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->request		= $this->env->getRequest();
		$this->session		= $this->env->getSession();
		$this->messenger	= $this->env->getMessenger();
		$this->logic		= new Logic_Admin_Log_Request( $this->env );
	}

	protected function canList(): bool
	{
		$acl	= $this->env->getAcl();
		return $acl->has( 'admin/log/request', 'list' ) && $acl->has( 'admin/log/request', 'filter' );
	}

	/**
	 *	Returns names of authenticated users, if users are available.
	 *	@param		object[]	$requests
	 *	@return		array<int|string,string>	Map of request IDs and usernames
	 *	@throws		ReflectionException
	 */
	protected function getUserNames( array $requests ): array
	{
		$userIds	= [];
		foreach( $requests as $request ){
			$session	= json_decode( $request->session ?? '', TRUE );
			$userId		= is_array( $session ) ? (int) ( $session['auth_user_id'] ?? 0 ) : 0;
			if( $userId > 0 )
				$userIds[$request->requestId]	= $userId;
		}
		if( [] === $userIds || !class_exists( 'Model_User' ) )
			return [];

		$names	= [];
		$model	= new Model_User( $this->env );
		foreach( $model->getAll( ['userId' => array_values( array_unique( $userIds ) )] ) as $user )
			$names[(int) $user->userId]	= $user->username;
		return array_map( static fn( int $userId ) => $names[$userId] ?? '#'.$userId, $userIds );
	}
}
