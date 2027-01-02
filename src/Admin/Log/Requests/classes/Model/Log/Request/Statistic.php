<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Model\Database\Table as DatabaseModel;

/**
 *	Number of requests by hour, method and response code. Contains no personal data.
 */
class Model_Log_Request_Statistic extends DatabaseModel
{
	protected string $name			= 'log_request_statistics';

	protected string $primaryKey	= 'requestStatisticId';

	protected array $columns		= [
		'requestStatisticId',
		'hour',
		'method',
		'responseCode',
		'requests',
		'timed',
		'timeSum',
		'timeMax',
		'time100',
		'time300',
		'time1000',
		'time3000',
	];

	protected array $indices		= [
		'hour',
		'method',
		'responseCode',
	];

	protected int $fetchMode		= PDO::FETCH_OBJ;
}
