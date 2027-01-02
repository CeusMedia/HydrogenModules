<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Entity;

/**
 *	Route, independent of its source (database or XML file).
 *	Instances made by fromArray have normalized values, only: No NULL (except IDs and dates), flags are 0 or 1.
 *	Nullable properties are needed for instances fetched directly from database by model.
 */
class Entity_Route extends Entity
{
	/**	Number (database) or hash of position and source (XML file) */
	public int|string|NULL $routeId	= NULL;
	public int $status				= 0;
	public int $regex				= 0;
	public int $code				= 0;
	public string $source			= '';
	public ?string $target			= '';
	public ?string $title			= '';

	/**	HTTP methods, separated by comma, empty means: all methods */
	public ?string $methods			= '';

	/**	Flag: apply on AJAX requests, too */
	public ?int $ajax				= 0;
	public ?int $createdAt			= NULL;

	/**
	 *	Returns list of HTTP methods from comma separated string. Empty list means: all methods.
	 *	@param		string		$methods
	 *	@return		array<string>
	 */
	public static function splitMethods( string $methods ): array
	{
		$list	= preg_split( '/[\s,]+/', strtoupper( $methods ), -1, PREG_SPLIT_NO_EMPTY ) ?: [];
		return in_array( '*', $list, TRUE ) ? [] : array_values( array_unique( $list ) );
	}

	/**
	 *	Indicates whether requests of this kind are handled by this route, regardless of the path.
	 *	Routes are for normal requests, and for AJAX requests, too, if flag "ajax" is set.
	 *	@param		string		$method
	 *	@param		bool		$isAjax
	 *	@return		bool
	 */
	public function acceptsRequest( string $method, bool $isAjax = FALSE ): bool
	{
		if( $isAjax && !$this->ajax )
			return FALSE;
		$methods	= $this->getMethods();
		$method		= strtoupper( $method );
		return [] === $methods
			|| in_array( $method, $methods, TRUE )
			|| ( 'HEAD' === $method && in_array( 'GET', $methods, TRUE ) );
	}

	/**
	 *	Returns everything defined by the editor, so without ID and date.
	 *	Routes of different sources are equal, if this data is equal.
	 *	@return		array<string,int|string>
	 */
	public function getData(): array
	{
		return [
			'status'	=> $this->status,
			'regex'		=> $this->regex,
			'code'		=> $this->code,
			'source'	=> $this->source,
			'target'	=> (string) $this->target,
			'title'		=> (string) $this->title,
			'methods'	=> (string) $this->methods,
			'ajax'		=> (int) $this->ajax,
		];
	}

	/**
	 *	Returns key to count hits by, made of everything deciding whether a request is matching.
	 *	So, changing target, code or title does not affect the key and it is the same for all sources.
	 *	Attention: Changing this algorithm will detach all hits counted before.
	 *	@return		string
	 */
	public function getHitKey(): string
	{
		return md5( join( "\n", [$this->regex ? 1 : 0, $this->ajax ? 1 : 0, join( ',', $this->getMethods( TRUE ) ), $this->source] ) );
	}

	/**
	 *	Returns list of HTTP methods. Empty list means: all methods.
	 *	@param		bool		$sorted		Flag: sort, to be comparable
	 *	@return		array<string>
	 */
	public function getMethods( bool $sorted = FALSE ): array
	{
		$list	= static::splitMethods( (string) $this->methods );
		if( $sorted )
			sort( $list );
		return $list;
	}

	public function isActive(): bool
	{
		return $this->status > 0;
	}

	/**
	 *	Returns a copy, having some values changed.
	 *	@param		array		$data		Map of values to change
	 *	@return		static
	 */
	public function with( array $data ): static
	{
		return static::fromArray( array_merge( $this->toArray(), $data ) );
	}

	/**
	 *	Normalizes values, since database and XML file deliver strings or nothing.
	 *	@param		array		$array
	 *	@return		array
	 */
	protected static function presetDynamicValues( array $array ): array
	{
		return [
			'routeId'	=> $array['routeId'] ?? NULL,
			'status'	=> (int) ( $array['status'] ?? 0 ) > 0 ? 1 : 0,
			'regex'		=> (int) (bool) ( $array['regex'] ?? 0 ),
			'code'		=> (int) ( $array['code'] ?? 0 ),
			'source'	=> (string) ( $array['source'] ?? '' ),
			'target'	=> (string) ( $array['target'] ?? '' ),
			'title'		=> (string) ( $array['title'] ?? '' ),
			'methods'	=> join( ', ', static::splitMethods( (string) ( $array['methods'] ?? '' ) ) ),
			'ajax'		=> (int) (bool) ( $array['ajax'] ?? 0 ),
			'createdAt'	=> isset( $array['createdAt'] ) ? (int) $array['createdAt'] : NULL,
		];
	}
}
