<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Environment;

/**
 *	Reads and changes routes stored in database.
 */
class Logic_Server_Router_Source_Database implements Logic_Server_Router_Source
{
	protected Model_Route $model;

	public function __construct( Environment $env )
	{
		$this->model	= new Model_Route( $env );
	}

	public function add( Entity_Route $route ): void
	{
		$this->model->add( $route->getData() + ['createdAt' => time()], FALSE );		//  keep tags, e.g. named groups in regular expressions
	}

	public function edit( int|string $id, array $data ): void
	{
		$this->model->edit( $id, $data, FALSE );
	}

	public function getAll( bool $activeOnly = FALSE ): array
	{
		$list		= [];
		$conditions	= $activeOnly ? ['status' => '> 0'] : [];
		/** @var Entity_Route $route */
		foreach( $this->model->getAll( $conditions, ['routeId' => 'ASC'] ) as $route )
			$list[$route->routeId]	= $route->with( [] );										//  normalize values fetched from database
		return $list;
	}

	public function remove( int|string $id ): void
	{
		$this->model->remove( $id );
	}
}
