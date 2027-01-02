<?php

use CeusMedia\HydrogenFramework\Model;

class Model_Relocation extends Model
{
	protected string $name			= 'relocations';

	protected array $columns		= [
		'relocationId',
		'creatorId',
		'status',
		'title',
		'url',
		'views',
		'createdAt',
		'usedAt',
	];

	protected string $primaryKey	= 'relocationId';

	protected array $indices		= [
		'status',
		'url',
		'createdAt',
		'usedAt',
	];

	protected int $fetchMode		= PDO::FETCH_OBJ;

	/**
	 *	Counts a view in one step, so views of parallel requests are not lost.
	 *	An activated relocation (status 1) will become a used one (status 2).
	 *	@param		int|string		$relocationId
	 *	@return		void
	 */
	public function countView( int|string $relocationId ): void
	{
		$query		= 'UPDATE `%s` SET `views` = `views` + 1, `usedAt` = :usedAt, `status` = IF(`status` = 1, 2, `status`) WHERE `relocationId` = :relocationId';
		$statement	= $this->env->getDatabase()->prepare( sprintf( $query, $this->getName() ) );
		$statement->execute( ['usedAt' => time(), 'relocationId' => $relocationId] );
	}

	/**
	 *	Indicates whether a (different) relocation has exactly this value.
	 *	Uses an own query, since values like "100%" or "> 5" would be understood as conditions otherwise.
	 *	@param		string				$column				Column to check: title or url
	 *	@param		string				$value
	 *	@param		int|string|NULL		$relocationId		ID of relocation to ignore
	 *	@return		bool
	 */
	public function isUsed( string $column, string $value, int|string|NULL $relocationId = NULL ): bool
	{
		if( !in_array( $column, ['title', 'url'], TRUE ) )
			throw new DomainException( 'Column "'.$column.'" is not supported' );
		$query		= 'SELECT COUNT(*) FROM `%s` WHERE `%s` = :value AND `relocationId` != :relocationId';
		$statement	= $this->env->getDatabase()->prepare( sprintf( $query, $this->getName(), $column ) );
		$statement->execute( ['value' => $value, 'relocationId' => $relocationId ?? 0] );
		return (int) $statement->fetchColumn() > 0;
	}

	/**
	 *	Indicates whether a URL is complete and can be redirected to.
	 *	@param		string		$url
	 *	@return		bool
	 */
	public static function isValidUrl( string $url ): bool
	{
		return 1 === preg_match( '@^https?://[^\s"<>\x00-\x1F\x7F]+$@Diu', $url ) && '' !== (string) parse_url( $url, PHP_URL_HOST );
	}
}
