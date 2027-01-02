<?php /** @noinspection SqlResolve */
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Logic;

/**
 *	Statistics and search on requests, logged by module Server:Log:Request.
 *
 *	Numbers of completed hours are read from hourly statistics, the running hour from logged requests directly.
 *	So, numbers of long periods are available even if logged requests have been removed already.
 *	Calls of jobs (method CLI) are not part of the statistics.
 */
class Logic_Admin_Log_Request extends Logic
{
	/** @var	array<string,array{0: string, 1: string}>	RANGES		Map of periods: start (relative to now), size of bucket */
	public const RANGES	= [
		'1d'	=> ['-23 hours', 'hour'],
		'7d'	=> ['-6 days', 'quarter'],
		'1m'	=> ['-1 month +1 day', 'day'],
		'3m'	=> ['-3 months +1 day', 'day'],
		'6m'	=> ['-6 months', 'week'],
		'12m'	=> ['-12 months', 'week'],
	];

	/** @var	int		GRACE_MINUTES		Time to wait for responses, before an hour is seen as completed */
	protected const GRACE_MINUTES	= 10;

	protected object $database;

	protected string $tableLog;

	protected string $tableStatistic;

	/**
	 *	Sum up completed hours. Repeats the last 24 hours to respect requests imported from file later.
	 *	Existing numbers are never replaced by lower ones, since logged requests could have been removed meanwhile.
	 *	@return		void
	 */
	public function aggregate(): void
	{
		$until	= $this->getCompletedUntil();
		$last	= $this->fetchValue( 'SELECT MAX(`hour`) FROM `'.$this->tableStatistic.'`' );
		$from	= '1970-01-01 00:00:00';
		if( NULL !== $last )
			$from	= min(
				( new DateTime( $last ) )->modify( '+1 hour' ),
				( clone $until )->modify( '-24 hours' )
			)->format( 'Y-m-d H:i:s' );

		$columns	= ['timed', 'timeSum', 'timeMax', 'time100', 'time300', 'time1000', 'time3000', 'requests'];			//  column "requests" must be last, since used in conditions before
		$updates	= array_map( static fn( string $column ) => sprintf(
			'`%1$s` = IF(VALUES(`requests`) >= `requests`, VALUES(`%1$s`), `%1$s`)', $column
		), $columns );

		$this->execute( '
			INSERT INTO `'.$this->tableStatistic.'`
				(`hour`, `method`, `responseCode`, `requests`, `timed`, `timeSum`, `timeMax`, `time100`, `time300`, `time1000`, `time3000`)
			'.$this->getLogSummaryQuery().'
			ON DUPLICATE KEY UPDATE '.join( ', ', $updates ), [
				'logFrom'	=> $from,
				'logUntil'	=> $until->format( 'Y-m-d H:i:s' ),
			] );
	}

	/**
	 *	@param		array		$filters
	 *	@return		int
	 */
	public function countRequests( array $filters ): int
	{
		[$where, $parameters]	= $this->getSearchConditions( $filters );
		return (int) $this->fetchValue( 'SELECT COUNT(*) FROM `'.$this->tableLog.'`'.$where, $parameters );
	}

	/**
	 *	Returns all data needed by dashboard.
	 *	@param		string		$rangeKey		Key of range, see RANGES
	 *	@return		object{from: DateTime, until: DateTime, bucket: string, buckets: array, codes: array, total: object, previous: ?object, first: ?DateTime}
	 */
	public function getStatistics( string $rangeKey ): object
	{
		[$modifier, $bucket]	= self::RANGES[$rangeKey];
		$now	= new DateTime();
		$from	= $this->floorDate( ( clone $now )->modify( $modifier ), $bucket );
		if( 'hour' !== $bucket )																	//  start with a whole day
			$from->setTime( 0, 0 );
		$until	= $this->nextBucket( $this->floorDate( clone $now, $bucket ), $bucket );

		$buckets	= [];
		for( $date = clone $from; $date < $until; $date = $this->nextBucket( $date, $bucket ) )
			$buckets[$date->format( 'Y-m-d H:i:s' )]	= $this->getEmptySummary();

		$codes	= [];
		$total	= $this->getEmptySummary();
		foreach( $this->fetchSummaries( $from, $until, $bucket ) as $row ){
			if( !isset( $buckets[$row->bucket] ) )
				continue;
			$this->addToSummary( $buckets[$row->bucket], $row );
			$this->addToSummary( $total, $row );
			$codes[(int) $row->responseCode]	= ( $codes[(int) $row->responseCode] ?? 0 ) + (int) $row->requests;
		}
		ksort( $codes );

		//  same duration directly before, only if there are numbers for the whole time
		$previous		= NULL;
		$seconds		= $now->getTimestamp() - $from->getTimestamp();
		$previousFrom	= $this->floorDate( ( clone $from )->modify( '-'.$seconds.' seconds' ), 'hour' );
		$first			= $this->fetchValue( 'SELECT MIN(`hour`) FROM `'.$this->tableStatistic.'`' );
		if( NULL !== $first && new DateTime( $first ) <= $previousFrom ){
			$previous	= $this->getEmptySummary();
			foreach( $this->fetchSummaries( $previousFrom, $from, 'hour' ) as $row )
				$this->addToSummary( $previous, $row );
		}

		return (object) [
			'from'		=> $from,
			'until'		=> $until,
			'bucket'	=> $bucket,
			'buckets'	=> $buckets,
			'codes'		=> $codes,
			'total'		=> $total,
			'previous'	=> $previous,
			'first'		=> NULL === $first ? NULL : new DateTime( $first ),
		];
	}

	/**
	 *	Returns top lists, based on logged requests (not on statistics).
	 *	@param		DateTime	$from
	 *	@param		int			$limit
	 *	@return		object{since: ?DateTime, paths: array, errors: array, slow: array, ips: array}
	 */
	public function getTopLists( DateTime $from, int $limit = 10 ): object
	{
		$parameters	= ['from' => $from->format( 'Y-m-d H:i:s' )];
		$path		= "SUBSTRING_INDEX(`url`, '?', 1)";
		$source		= ' FROM `'.$this->tableLog.'` WHERE `timestamp` >= :from ';
		$limit		= ' LIMIT '.max( 1, $limit );
		$since		= $this->fetchValue( 'SELECT MIN(`timestamp`) FROM `'.$this->tableLog.'`' );
		return (object) [
			'since'		=> NULL === $since ? NULL : new DateTime( $since ),
			'paths'		=> $this->fetchAll( 'SELECT '.$path.' AS `path`, COUNT(*) AS `requests`'.$source
				.'AND `url` IS NOT NULL GROUP BY `path` ORDER BY `requests` DESC, `path`'.$limit, $parameters ),
			'errors'	=> $this->fetchAll( 'SELECT '.$path.' AS `path`, `responseCode`, COUNT(*) AS `requests`'.$source
				.'AND `responseCode` >= 400 AND `url` IS NOT NULL GROUP BY `path`, `responseCode` ORDER BY `requests` DESC, `path`'.$limit, $parameters ),
			'slow'		=> $this->fetchAll( 'SELECT '.$path.' AS `path`, COUNT(*) AS `requests`, AVG(`responseTime`) AS `time`'.$source
				.'AND `responseTime` IS NOT NULL AND `url` IS NOT NULL GROUP BY `path` HAVING `requests` >= 5 ORDER BY `time` DESC'.$limit, $parameters ),
			'ips'		=> $this->fetchAll( 'SELECT `ip`, COUNT(*) AS `requests`, SUM(`responseCode` >= 400) AS `errors`'.$source
				."AND `ip` != '' GROUP BY `ip` ORDER BY `requests` DESC, `ip`".$limit, $parameters ),
		];
	}

	/**
	 *	@param		array		$filters
	 *	@param		int			$offset
	 *	@param		int			$limit
	 *	@return		object[]	List of requests without headers, body and response content
	 */
	public function getRequests( array $filters, int $offset, int $limit ): array
	{
		[$where, $parameters]	= $this->getSearchConditions( $filters );
		return $this->fetchAll( '
			SELECT `requestId`, `ip`, `sessionId`, `method`, `url`, `session`, `responseCode`, `responseTime`, `responseType`, `timestamp`,
				IF(`method` = \'CLI\', `request`, NULL) AS `request`
			FROM `'.$this->tableLog.'`'.$where.'
			ORDER BY `timestamp` DESC, `requestId` DESC
			LIMIT '.max( 1, $limit ).' OFFSET '.max( 0, $offset ), $parameters );
	}

	/**
	 *	@return		string[]
	 */
	public function getMethods(): array
	{
		return array_column( $this->fetchAll( 'SELECT DISTINCT `method` FROM `'.$this->tableLog.'` ORDER BY `method`' ), 'method' );
	}

	/**
	 *	@return		int			Number of removed entries
	 */
	public function removeOldStatistics(): int
	{
		$months	= (int) $this->env->getConfig()->get( 'module.admin_log_requests.statistics.months', 0 );
		if( $months < 1 )
			return 0;
		return $this->execute( 'DELETE FROM `'.$this->tableStatistic.'` WHERE `hour` < :threshold', [
			'threshold'	=> ( new DateTime() )->modify( '-'.$months.' months' )->format( 'Y-m-d H:i:s' ),
		] )->rowCount();
	}

	//  --  PROTECTED  --  //

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	protected function __onInit(): void
	{
		$this->database			= $this->env->getDatabase();
		$this->tableLog			= ( new Model_Log_Request( $this->env ) )->getName();
		$this->tableStatistic	= ( new Model_Log_Request_Statistic( $this->env ) )->getName();
	}

	protected function addToSummary( object $summary, object $row ): void
	{
		$class	= intdiv( (int) $row->responseCode, 100 );
		$key	= $class >= 2 && $class <= 5 ? 's'.$class : 's0';
		$summary->{$key}	+= (int) $row->requests;
		foreach( ['requests', 'timed', 'time100', 'time300', 'time1000', 'time3000'] as $column )
			$summary->{$column}	+= (int) $row->{$column};
		$summary->timeSum	+= (float) $row->timeSum;
		$summary->timeMax	= max( $summary->timeMax, (float) $row->timeMax );
	}

	protected function execute( string $query, array $parameters = [] ): PDOStatement
	{
		$statement	= $this->database->prepare( $query );
		$statement->execute( $parameters );
		return $statement;
	}

	protected function fetchAll( string $query, array $parameters = [] ): array
	{
		return $this->execute( $query, $parameters )->fetchAll( PDO::FETCH_OBJ );
	}

	protected function fetchValue( string $query, array $parameters = [] ): ?string
	{
		$value	= $this->execute( $query, $parameters )->fetchColumn();
		return FALSE === $value || NULL === $value ? NULL : (string) $value;
	}

	/**
	 *	Returns numbers by bucket and response code.
	 *	@param		DateTime	$from
	 *	@param		DateTime	$until
	 *	@param		string		$bucket
	 *	@return		object[]
	 */
	protected function fetchSummaries( DateTime $from, DateTime $until, string $bucket ): array
	{
		$completed	= min( $until, max( $from, $this->getCompletedUntil() ) );
		$expression	= match( $bucket ){
			'hour'		=> '`hour`',
			'quarter'	=> 'DATE(`hour`) + INTERVAL (HOUR(`hour`) DIV 6) * 6 HOUR',
			'day'		=> 'CAST(DATE(`hour`) AS DATETIME)',
			'week'		=> 'CAST(DATE(`hour`) - INTERVAL WEEKDAY(`hour`) DAY AS DATETIME)',
		};
		$columns	= '`hour`, `method`, `responseCode`, `requests`, `timed`, `timeSum`, `timeMax`, `time100`, `time300`, `time1000`, `time3000`';
		return $this->fetchAll( '
			SELECT
				'.$expression.' AS `bucket`, `responseCode`,
				SUM(`requests`) AS `requests`, SUM(`timed`) AS `timed`, SUM(`timeSum`) AS `timeSum`, MAX(`timeMax`) AS `timeMax`,
				SUM(`time100`) AS `time100`, SUM(`time300`) AS `time300`, SUM(`time1000`) AS `time1000`, SUM(`time3000`) AS `time3000`
			FROM (
				SELECT '.$columns.' FROM `'.$this->tableStatistic.'` WHERE `hour` >= :from AND `hour` < :completed
				UNION ALL
				'.$this->getLogSummaryQuery().'
			) AS `summary`
			GROUP BY 1, 2', [
				'from'		=> $from->format( 'Y-m-d H:i:s' ),
				'completed'	=> $completed->format( 'Y-m-d H:i:s' ),
				'logFrom'	=> $completed->format( 'Y-m-d H:i:s' ),
				'logUntil'	=> $until->format( 'Y-m-d H:i:s' ),
			] );
	}

	protected function floorDate( DateTime $date, string $bucket ): DateTime
	{
		return match( $bucket ){
			'hour'		=> $date->setTime( (int) $date->format( 'G' ), 0 ),
			'quarter'	=> $date->setTime( intdiv( (int) $date->format( 'G' ), 6 ) * 6, 0 ),
			'day'		=> $date->setTime( 0, 0 ),
			'week'		=> $date->setTime( 0, 0 )->modify( '-'.( (int) $date->format( 'N' ) - 1 ).' days' ),
		};
	}

	protected function getCompletedUntil(): DateTime
	{
		return $this->floorDate( ( new DateTime() )->modify( '-'.self::GRACE_MINUTES.' minutes' ), 'hour' );
	}

	protected function getEmptySummary(): object
	{
		return (object) [
			'requests'	=> 0,
			's2'		=> 0,
			's3'		=> 0,
			's4'		=> 0,
			's5'		=> 0,
			's0'		=> 0,
			'timed'		=> 0,
			'timeSum'	=> .0,
			'timeMax'	=> .0,
			'time100'	=> 0,
			'time300'	=> 0,
			'time1000'	=> 0,
			'time3000'	=> 0,
		];
	}

	/**
	 *	Returns query to sum up logged requests by hour, needing parameters "logFrom" and "logUntil".
	 *	@return		string
	 */
	protected function getLogSummaryQuery(): string
	{
		return '
			SELECT
				CAST(DATE_FORMAT(`timestamp`, \'%Y-%m-%d %H:00:00\') AS DATETIME) AS `hour`,
				`method`,
				COALESCE(`responseCode`, 0) AS `responseCode`,
				COUNT(*) AS `requests`,
				COUNT(`responseTime`) AS `timed`,
				COALESCE(SUM(`responseTime`), 0) AS `timeSum`,
				COALESCE(MAX(`responseTime`), 0) AS `timeMax`,
				COALESCE(SUM(`responseTime` < 100), 0) AS `time100`,
				COALESCE(SUM(`responseTime` >= 100 AND `responseTime` < 300), 0) AS `time300`,
				COALESCE(SUM(`responseTime` >= 300 AND `responseTime` < 1000), 0) AS `time1000`,
				COALESCE(SUM(`responseTime` >= 1000 AND `responseTime` < 3000), 0) AS `time3000`
			FROM `'.$this->tableLog.'`
			WHERE `timestamp` >= :logFrom AND `timestamp` < :logUntil AND `method` != \'CLI\'
			GROUP BY 1, 2, 3';
	}

	/**
	 *	@param		array		$filters
	 *	@return		array{0: string, 1: array<string,string>}
	 */
	protected function getSearchConditions( array $filters ): array
	{
		$filters	= array_filter( array_map( static fn( $value ) => trim( (string) $value ), $filters ), static fn( string $value ) => '' !== $value );
		$conditions	= [];
		$parameters	= [];
		if( isset( $filters['url'] ) ){
			$conditions[]			= "(`url` LIKE :url OR (`method` = 'CLI' AND `request` LIKE :command))";
			$parameters['url']		= '%'.addcslashes( $filters['url'], '\\%_' ).'%';
			$parameters['command']	= $parameters['url'];
		}
		$method	= $filters['method'] ?? '';
		if( 'all' === $method )
			unset( $filters['method'] );
		else if( '' === $method )
			$conditions[]	= "`method` != 'CLI'";
		foreach( ['ip', 'method', 'sessionId'] as $key ){
			if( isset( $filters[$key] ) ){
				$conditions[]		= '`'.$key.'` = :'.$key;
				$parameters[$key]	= $filters[$key];
			}
		}
		if( isset( $filters['status'] ) ){
			if( 1 === preg_match( '/^([1-5])xx$/', $filters['status'], $matches ) ){
				$conditions[]	= sprintf( '`responseCode` BETWEEN %1$d00 AND %1$d99', $matches[1] );
			}
			else if( 'errors' === $filters['status'] )
				$conditions[]	= '`responseCode` >= 400';
			else if( 'noResponse' === $filters['status'] )
				$conditions[]	= '`responseCode` IS NULL';
			else{
				$conditions[]			= '`responseCode` = :status';
				$parameters['status']	= (string) (int) $filters['status'];
			}
		}
		if( isset( $filters['time'] ) ){
			$conditions[]			= '`responseTime` >= :time';
			$parameters['time']		= (string) (int) $filters['time'];
		}
		foreach( ['from' => '>=', 'until' => '<'] as $key => $operator ){
			$date	= isset( $filters[$key] ) ? date_create( $filters[$key] ) : FALSE;
			if( FALSE === $date )
				continue;
			if( 'until' === $key )																	//  given minute is included
				$date->modify( '+1 minute' );
			$conditions[]		= '`timestamp` '.$operator.' :'.$key;
			$parameters[$key]	= $date->format( 'Y-m-d H:i:s' );
		}
		return [$conditions ? ' WHERE '.join( ' AND ', $conditions ) : '', $parameters];
	}

	protected function nextBucket( DateTime $date, string $bucket ): DateTime
	{
		return ( clone $date )->modify( match( $bucket ){
			'hour'		=> '+1 hour',
			'quarter'	=> '+6 hours',
			'day'		=> '+1 day',
			'week'		=> '+7 days',
		} );
	}
}
