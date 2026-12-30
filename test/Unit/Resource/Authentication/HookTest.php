<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Resource\Authentication;

use CeusMedia\Common\Exception\HTTP\Client as HttpClientException;
use CeusMedia\Common\Net\HTTP\Method;
use CeusMedia\Common\Net\HTTP\PartitionSession;
use CeusMedia\Common\Net\HTTP\Request;
use CeusMedia\Common\Net\HTTP\Response;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use Hook_Auth;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 *	Tests handling of denied access without login.
 *	Redirections are thrown as exceptions, having the target as message.
 */
class HookTest extends TestCase
{
	protected Response $response;

	public function testOnAppHttpException_redirectsToLogin(): void
	{
		self::assertSame( 'auth/login?from=work%2Finvoice%2Fedit%2F181', $this->getRedirect( 403 ) );
	}

	public function testOnAppHttpException_carriesQueryParameters(): void
	{
		$url	= $this->getRedirect( 403, ['__path' => 'x', 'page' => '2', 'q' => 'a&b', 'login' => 'me'] );
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $parameters );
		self::assertSame( ['from' => 'work/invoice/edit/181?page=2&q=a%26b'], $parameters );
	}

	public function testOnAppHttpException_post_doesNotCarryPage(): void
	{
		self::assertSame( 'auth/login', $this->getRedirect( 403, [], 'POST' ) );
	}

	public function testOnAppHttpException_ajax_responds401(): void
	{
		$hook	= $this->createHook( 403, [], 'GET', NULL, 'work/invoice', TRUE );
		self::assertTrue( $hook->onAppHttpException() );
		self::assertStringStartsWith( '401', $this->response->getStatus() );
		self::assertSame( 401, json_decode( $hook->getPayload()['content'], TRUE )['code'] );
	}

	public function testOnAppHttpException_ignoresOtherCases(): void
	{
		self::assertFalse( $this->createHook( 404 )->onAppHttpException(), 'not found' );
		self::assertFalse( $this->createHook( 403, [], 'GET', 1 )->onAppHttpException(), 'logged in' );
		self::assertFalse( $this->createHook( 403, [], 'GET', NULL, 'auth/local' )->onAppHttpException(), 'login itself' );
	}

	protected function getRedirect( int $code, array $query = [], string $method = 'GET' ): string
	{
		try{
			$this->createHook( $code, $query, $method )->onAppHttpException();
		}
		catch( RuntimeException $e ){
			return $e->getMessage();
		}
		self::fail( 'No redirection' );
	}

	protected function createHook( int $code, array $query = [], string $method = 'GET', ?int $userId = NULL, string $controller = 'work/invoice', bool $isAjax = FALSE ): Hook_Auth
	{
		$request	= $this->createStub( Request::class );
		$request->method( 'getMethod' )->willReturn( new Method( $method ) );
		$request->method( 'isAjax' )->willReturn( $isAjax );
		$request->method( 'getAllFromSource' )->willReturn( $query );
		$request->method( 'get' )->willReturnCallback( static fn( string $key ) => [
			'__controller'	=> $controller,
			'__action'		=> 'edit',
			'__arguments'	=> ['181'],
		][$key] ?? NULL );

		$session	= $this->createStub( PartitionSession::class );
		$session->method( 'get' )->willReturn( $userId );

		$this->response	= new Response();
		$environment	= $this->createStub( WebEnvironment::class );
		$environment->method( 'getRequest' )->willReturn( $request );
		$environment->method( 'getResponse' )->willReturn( $this->response );
		$environment->method( 'getSession' )->willReturn( $session );
		$environment->method( 'restart' )->willReturnCallback( static function( ?string $uri ): void {
			throw new RuntimeException( (string) $uri );
		} );

		$hook		= new Hook_Auth( $environment, $this );
		$payload	= ['exception' => HttpClientException::create( 'Test', $code ), 'content' => NULL];
		$hook->setPayload( $payload );
		return $hook;
	}
}
