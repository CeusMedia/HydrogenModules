<?php

use CeusMedia\HydrogenFramework\Logic;

/**
 *	Counts requests handled by routes, to find routes not needed anymore.
 *	Counting is optional: Without database or table, routes are working, but are not counted.
 */
class Logic_Server_Router_Hit extends Logic
{
	protected ?Model_Route_Hit $model	= NULL;

	/**
	 *	Counts a request. Never fails, since visitors must reach the target in any case.
	 *	@param		Entity_Route	$route
	 *	@return		void
	 */
	public function count( Entity_Route $route ): void
	{
		if( !$this->env->getConfig()->get( 'module.server_router.hits' ) )
			return;
		$this->execute( '
			INSERT INTO `%s` (`routeKey`, `source`, `hits`, `firstHitAt`, `lastHitAt`)
			VALUES (:routeKey, :source, 1, :firstHitAt, :lastHitAt)
			ON DUPLICATE KEY UPDATE `hits` = `hits` + 1, `lastHitAt` = VALUES(`lastHitAt`)', [
				'routeKey'		=> $route->getHitKey(),
				'source'		=> mb_substr( $route->source, 0, 255, 'UTF-8' ),
				'firstHitAt'	=> time(),
				'lastHitAt'		=> time(),
			] );
	}

	/**
	 *	@return		array<string,object>|NULL		Map of hits, firstHitAt and lastHitAt by route key, NULL if not available
	 */
	public function getAll(): ?array
	{
		$statement	= $this->execute( 'SELECT `routeKey`, `hits`, `firstHitAt`, `lastHitAt` FROM `%s`' );
		if( NULL === $statement )
			return NULL;
		$list	= [];
		foreach( $statement->fetchAll( PDO::FETCH_OBJ ) as $row )
			$list[$row->routeKey]	= (object) [
				'hits'			=> (int) $row->hits,
				'firstHitAt'	=> (int) $row->firstHitAt,
				'lastHitAt'		=> (int) $row->lastHitAt,
			];
		return $list;
	}

	/**
	 *	Keeps number of hits if key of a route has changed.
	 *	@param		string		$oldKey
	 *	@param		string		$newKey
	 *	@return		void
	 */
	public function move( string $oldKey, string $newKey ): void
	{
		$this->remove( $newKey );																	//  remains of a former route
		$this->execute( 'UPDATE `%s` SET `routeKey` = :newKey WHERE `routeKey` = :oldKey', ['newKey' => $newKey, 'oldKey' => $oldKey] );
	}

	public function remove( string $key ): void
	{
		$this->execute( 'DELETE FROM `%s` WHERE `routeKey` = :routeKey', ['routeKey' => $key] );
	}

	/**
	 *	@param		string		$query			Query with placeholder for table name
	 *	@param		array		$parameters
	 *	@return		PDOStatement|NULL			NULL if failed or no database is available
	 */
	protected function execute( string $query, array $parameters = [] ): ?PDOStatement
	{
		$database	= $this->env->getDatabase();
		if( NULL === $database )
			return NULL;
		try{
			$this->model	??= new Model_Route_Hit( $this->env );
			$statement		= $database->prepare( sprintf( $query, $this->model->getName() ) );
			$statement->execute( $parameters );
			return $statement;
		}
		catch( Throwable $e ){
			$this->env->getLog()?->log( 'error', 'Server:Router: Counting hits failed: '.$e->getMessage() );
			return NULL;
		}
	}
}
