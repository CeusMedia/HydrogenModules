<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Resource\FileBucket;

use Entity_File;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 4 ).'/src/Resource/FileBucket/classes/Entity/File.php';

#[CoversClass( Entity_File::class )]
class EntityTest extends TestCase
{
	/**
	 *	@return		array<string,array{class-string,string}>
	 */
	public static function provideEntities(): array
	{
		return [
			'Entity_File'	=> [Entity_File::class, 'createdAt'],
		];
	}

	#[DataProvider( 'provideEntities' )]
	#[RequiresPhpExtension( 'pdo_sqlite' )]
	public function testFetchByPdo_keepsStoredTime( string $className, string $key ): void
	{
		$statement	= ( new PDO( 'sqlite::memory:' ) )->query( 'SELECT 1234 AS '.$key );
		$statement->setFetchMode( PDO::FETCH_CLASS, $className );
		self::assertSame( 1234, $statement->fetch()->get( $key ) );
	}

	#[DataProvider( 'provideEntities' )]
	public function testCreate_setsTimeIfNotGiven( string $className, string $key ): void
	{
		foreach( [new $className(), $className::fromScratch(), $className::fromArray( ['status' => 1] )] as $entity )
			self::assertGreaterThanOrEqual( time() - 5, $entity->get( $key ) );
		self::assertSame( 1234, $className::fromArray( [$key => 1234] )->get( $key ) );
	}
}
