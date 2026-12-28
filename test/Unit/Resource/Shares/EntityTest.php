<?php
declare(strict_types=1);

namespace CeusMedia\HydrogenModulesUnitTest\Resource\Shares;

use Entity_Share;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 4 ).'/src/Resource/Shares/classes/Model/Share.php';
require_once dirname( __DIR__, 4 ).'/src/Resource/Shares/classes/Entity/Share.php';

#[CoversClass( Entity_Share::class )]
class EntityTest extends TestCase
{
	#[RequiresPhpExtension( 'pdo_sqlite' )]
	public function testFetchByPdo_keepsStoredValues(): void
	{
		$statement	= ( new PDO( 'sqlite::memory:' ) )->query( "SELECT 7 AS shareId, 'stored-uuid' AS uuid, 1234 AS createdAt" );
		$statement->setFetchMode( PDO::FETCH_CLASS, Entity_Share::class );
		$share		= $statement->fetch();
		self::assertSame( 7, $share->shareId );
		self::assertSame( 'stored-uuid', $share->uuid );
		self::assertSame( 1234, $share->createdAt );
	}

	public function testFromArray_newShare_getsUuidAndCreationTime(): void
	{
		foreach( [Entity_Share::fromArray( ['path' => 'a'] ), Entity_Share::fromScratch(), new Entity_Share()] as $share ){
			self::assertMatchesRegularExpression( '/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', $share->uuid );
			self::assertGreaterThanOrEqual( time() - 5, $share->createdAt );
		}
	}

	public function testFromArray_givenValues_areKept(): void
	{
		$share	= Entity_Share::fromArray( ['uuid' => 'given', 'createdAt' => 1234] );
		self::assertSame( 'given', $share->uuid );
		self::assertSame( 1234, $share->createdAt );
	}
}
