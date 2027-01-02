<?php

use CeusMedia\HydrogenFramework\Model;

/**
 *	Number of requests handled by a route. Contains no data of visitors.
 *	Routes are identified by key, since routes of XML files have no ID.
 */
class Model_Route_Hit extends Model
{
	protected string $name			= 'route_hits';

	protected array $columns		= [
		'routeKey',
		'source',
		'hits',
		'firstHitAt',
		'lastHitAt',
	];

	protected string $primaryKey	= 'routeKey';

	protected array $indices		= [
		'lastHitAt',
	];

	protected int $fetchMode		= PDO::FETCH_OBJ;
}
