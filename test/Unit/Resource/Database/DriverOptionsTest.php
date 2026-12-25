<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Resource\Database;

use CeusMedia\Common\ADT\Collection\Dictionary;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Resource_Database;

/**
 *	Tests mapping of configured driver options to PDO constants.
 */
class DriverOptionsTest extends TestCase
{
	public function testRealizeDriverOptions_mapsOptionsWithoutDeprecation(): void
	{
		if( !extension_loaded( 'pdo_mysql' ) )
			self::markTestSkipped( 'Extension pdo_mysql is not available' );
		$messages	= [];
		set_error_handler( static function( int $level, string $message ) use ( &$messages ): bool {
			$messages[]	= $message;
			return TRUE;
		} );
		try{
			$options	= $this->realize( ['option.ATTR_CASE' => 'LOWER'] );
		}
		finally{
			restore_error_handler();
		}
		self::assertSame( [], $messages );
		self::assertSame( PDO::CASE_LOWER, $options[PDO::ATTR_CASE] );
		self::assertSame( PDO::ERRMODE_EXCEPTION, $options[PDO::ATTR_ERRMODE] );
		self::assertTrue( $options[1000] );													//  value of (PDO::MYSQL_)ATTR_USE_BUFFERED_QUERY
		self::assertSame( "SET NAMES 'utf8';", $options[1002] );							//  value of (PDO::MYSQL_)ATTR_INIT_COMMAND
	}

	public function testRealizeDriverOptions_unknownOption_throwsException(): void
	{
		$this->expectException( InvalidArgumentException::class );
		$this->realize( ['option.MYSQL_ATTR_UNKNOWN' => TRUE] );
	}

	protected function realize( array $options ): array
	{
		$class		= new ReflectionClass( Resource_Database::class );
		$resource	= $class->newInstanceWithoutConstructor();
		$class->getProperty( 'options' )->setValue( $resource, new Dictionary( $options ) );
		return $class->getMethod( 'realizeDriverOptions' )->invoke( $resource );
	}
}
