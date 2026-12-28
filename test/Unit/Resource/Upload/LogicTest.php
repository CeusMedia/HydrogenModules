<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Resource\Upload;

use CeusMedia\HydrogenFramework\Environment;
use InvalidArgumentException;
use Logic_Upload;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once dirname( __DIR__, 4 ).'/src/Resource/Upload/classes/Logic/Upload.php';

#[CoversClass( Logic_Upload::class )]
class LogicTest extends TestCase
{
	protected string $file;

	/**
	 *	@return		array<string,array{mixed}>
	 */
	public static function provideErrors(): array
	{
		return [
			'integer'		=> [0],
			'string'		=> ['0'],
			'empty'			=> [''],
			'other error'	=> ['1'],
			'list'			=> [['0']],
		];
	}

	#[DataProvider( 'provideErrors' )]
	public function testSetUpload_fileNotUploaded_isRejectedAndKept( mixed $error ): void
	{
		$logic	= new Logic_Upload( $this->createStub( Environment::class ) );
		foreach( [$this->file, [$this->file]] as $tempFile ){
			try{
				$logic->setUpload( ['name' => 'a.txt', 'type' => 'text/plain', 'size' => 6, 'tmp_name' => $tempFile, 'error' => $error] );
				self::fail( 'No exception thrown' );
			}
			catch( InvalidArgumentException ){
				self::assertNotEmpty( $logic->getError() );
				self::assertSame( '', $logic->getObject()->tmp_name );
			}
		}
		unset( $logic );
		self::assertStringEqualsFile( $this->file, 'secret' );
	}

	public function testSetUpload_withoutFile_isRejected(): void
	{
		$this->expectException( InvalidArgumentException::class );
		( new Logic_Upload( $this->createStub( Environment::class ) ) )->setUpload( ['name' => 'a.txt', 'error' => 0] );
	}

	public function testSetUpload_failedUpload_keepsError(): void
	{
		$logic	= new Logic_Upload( $this->createStub( Environment::class ) );
		$logic->setUpload( ['name' => 'a.txt', 'type' => '', 'size' => 0, 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE] );
		self::assertSame( UPLOAD_ERR_INI_SIZE, $logic->getError() );
		$this->expectException( RuntimeException::class );
		$logic->getFileName();
	}

	public function testSetUpload_uploadedFile_isAccepted(): void
	{
		$logic	= new class( $this->createStub( Environment::class ) ) extends Logic_Upload{
			protected function isUploadedFile( string $filePath ): bool
			{
				return is_file( $filePath );
			}
		};
		$logic->setUpload( (object) ['name' => 'a b.txt', 'type' => 'text/plain', 'size' => 6, 'tmp_name' => $this->file, 'error' => 0] );
		self::assertSame( 'a_b.txt', $logic->getFileName() );
		self::assertSame( 'secret', $logic->getContent() );
	}

	/**
	 *	@return		array<string,array{string,float|NULL}>
	 */
	public static function providePhpLimits(): array
	{
		return [
			'unlimited memory'	=> ['-1', NULL],
			'disabled'			=> ['0', NULL],
			'empty'				=> ['', NULL],
			'bytes'				=> ['2097152', 2097152.],
			'megabytes'			=> ['8M', 8e6],
			'lowercase'			=> ['8m', 8e6],
			'gigabytes'			=> [' 1g ', 1e9],
			'kilobytes'			=> ['512k', 524288.],
		];
	}

	#[DataProvider( 'providePhpLimits' )]
	public function testParsePhpLimit( string $value, ?float $expected ): void
	{
		$logic	= new class( $this->createStub( Environment::class ) ) extends Logic_Upload{
			public static function parse( string $value ): ?float
			{
				return static::parsePhpLimit( $value );
			}
		};
		self::assertSame( $expected, $logic::parse( $value ) );
	}

	public function testGetMaxUploadSize_unlimitedMemory_usesOtherLimits(): void
	{
		$memoryLimit	= (string) ini_get( 'memory_limit' );
		ini_set( 'memory_limit', '-1' );
		try{
			self::assertSame( 1000, Logic_Upload::getMaxUploadSize( ['own' => 1000] ) );
			self::assertSame( 2000, Logic_Upload::getMaxUploadSize( ['own' => '2kB', 'large' => PHP_INT_MAX] ) );
			self::assertGreaterThan( 0, Logic_Upload::getMaxUploadSize() );
		}
		finally{
			ini_set( 'memory_limit', $memoryLimit );
		}
	}

	protected function setUp(): void
	{
		$this->file	= (string) tempnam( sys_get_temp_dir(), 'upload' );
		file_put_contents( $this->file, 'secret' );
	}

	protected function tearDown(): void
	{
		if( file_exists( $this->file ) )
			unlink( $this->file );
	}
}
