<?php
declare(strict_types=1);

/**
 *	Source of routes. Used by the hook, handling requests, and by the editor of module Admin:Routes.
 */
interface Logic_Server_Router_Source
{
	/**
	 *	@param		Entity_Route	$route		Route to store, its ID will be ignored
	 *	@return		void
	 *	@throws		RuntimeException			if source is not readable or writable
	 */
	public function add( Entity_Route $route ): void;

	/**
	 *	@param		int|string		$id
	 *	@param		array			$data		Map of values to change
	 *	@return		void
	 *	@throws		RuntimeException			if source is not readable or writable
	 */
	public function edit( int|string $id, array $data ): void;

	/**
	 *	Returns routes in order of their priority.
	 *	@param		bool			$activeOnly
	 *	@return		array<int|string,Entity_Route>		Map of routes by ID
	 *	@throws		RuntimeException			if source is not readable
	 */
	public function getAll( bool $activeOnly = FALSE ): array;

	/**
	 *	@param		int|string		$id
	 *	@return		void
	 *	@throws		RuntimeException			if source is not readable or writable
	 */
	public function remove( int|string $id ): void;
}
