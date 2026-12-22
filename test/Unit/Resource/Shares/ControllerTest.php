<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Resource\Shares;

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\Net\HTTP\Method;
use CeusMedia\Common\Net\HTTP\Request;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger;
use Controller_Share;
use Logic_Share;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

/**
 *	Tests check of CAPTCHA code on requesting a shared file.
 *	Redirections are thrown as exceptions, having the target as message.
 */
class ControllerTest extends TestCase
{
	protected Dictionary $session;

	public function testIndex_correctCode_redirectsToFile(): void
	{
		self::assertSame( 'file/invoice/1.pdf', $this->post( 'abc123', 'abc123' ) );
	}

	public function testIndex_wrongCode_isRejected(): void
	{
		self::assertSame( 'uuid', $this->post( 'wrong', 'abc123' ) );
	}

	public function testIndex_missingCode_isRejected(): void
	{
		self::assertSame( 'uuid', $this->post( NULL, 'abc123' ) );
	}

	public function testIndex_missingCodeWithoutSession_isRejected(): void
	{
		self::assertSame( 'uuid', $this->post( NULL, NULL ) );
	}

	public function testIndex_emptyCode_isRejected(): void
	{
		self::assertSame( 'uuid', $this->post( '', '' ) );
	}

	public function testIndex_codeIsValidOnlyOnce(): void
	{
		$this->post( 'abc123', 'abc123' );
		self::assertFalse( $this->session->has( 'captcha' ) );
		$this->post( 'wrong', 'abc123' );
		self::assertFalse( $this->session->has( 'captcha' ) );
	}

	/**
	 *	Sends code by POST and returns target of redirection.
	 */
	protected function post( ?string $sent, ?string $expected ): string
	{
		$this->session	= new Dictionary( NULL === $expected ? [] : ['captcha' => $expected] );

		$method		= $this->createStub( Method::class );
		$method->method( 'isPost' )->willReturn( TRUE );
		$request	= $this->createStub( Request::class );
		$request->method( 'getMethod' )->willReturn( $method );
		$request->method( 'get' )->willReturn( $sent );
		$logic		= $this->createStub( Logic_Share::class );
		$logic->method( 'getByUuid' )->willReturn( self::createShare() );

		$controller	= $this->getMockBuilder( Controller_Share::class )
			->disableOriginalConstructor()
			->onlyMethods( ['restart', 'getWords'] )
			->getMock();
		$controller->method( 'getWords' )->willReturn( ['errorCaptchaInvalid' => '-', 'errorShareInvalid' => '-'] );
		$controller->method( 'restart' )->willReturnCallback( static function( ?string $uri ): void {
			throw new RuntimeException( (string) $uri );
		} );
		foreach( [
			'request'	=> $request,
			'session'	=> $this->session,
			'messenger'	=> $this->createStub( Messenger::class ),
			'logic'		=> $logic,
		] as $name => $value )
			( new ReflectionProperty( Controller_Share::class, $name ) )->setValue( $controller, $value );

		try{
			$controller->index( 'uuid' );
		}
		catch( RuntimeException $e ){
			return $e->getMessage();
		}
		self::fail( 'No redirection' );
	}

	protected static function createShare(): object
	{
		$share	= ( new ReflectionClass( 'Entity_Share' ) )->newInstanceWithoutConstructor();
		$share->path	= 'invoice/1.pdf';
		return $share;
	}
}
