<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Server\System\Exception;

use CeusMedia\Common\ADT\URL;
use CeusMedia\Common\Net\HTTP\Request;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use Hook_System_Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class HookTest extends TestCase
{
	/**
	 *	@return		array<string,array{string,string,string}>
	 */
	public static function provideUrls(): array
	{
		return [
			'complete'			=> ['http', 'example.com', 'http://example.com/work/edit/1?x=1&y=2'],
			'without scheme'	=> ['', 'example.com', '/work/edit/1?x=1&y=2'],
			'without host'		=> ['http', '', '/work/edit/1?x=1&y=2'],
		];
	}

	#[DataProvider( 'provideUrls' )]
	public function testGetExceptionUrlFromRequest( string $scheme, string $host, string $expected ): void
	{
		$url	= new URL( '/work/edit/1?x=1&y=2' );
		$url->setScheme( $scheme );
		$url->setHost( $host );

		$request		= $this->createStub( Request::class );
		$request->method( 'getUrl' )->willReturn( $url );
		$environment	= $this->createStub( WebEnvironment::class );
		$environment->method( 'getRequest' )->willReturn( $request );

		$hook	= new Hook_System_Exception( $environment, $this );
		$method	= new ReflectionMethod( $hook, 'getExceptionUrlFromRequest' );
		self::assertSame( $expected, $method->invoke( $hook ) );
	}
}
