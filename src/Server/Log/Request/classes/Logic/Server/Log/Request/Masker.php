<?php
declare(strict_types=1);

/**
 *	Masks sensitive values in request data, before these are stored in log.
 *	Names of parameters, cookies and headers stay readable, only values are replaced.
 */
class Logic_Server_Log_Request_Masker
{
	public const MASK				= '***';

	public const DEFAULT_KEYS		= '*passw*,*kennwort*,*pwd*,*secret*,*token*,*credential*,*iban*,*card*number*,*api*key*,*access*key*,*private*key*,*confirm*code*,*verif*code*,pass,*_pass,pw,*_pw,pin,*_pin,tan,otp,key,code,bic,cvc,cvv,signature';

	public const DEFAULT_HEADERS	= 'cookie,set-cookie,authorization,proxy-authorization';

	public const DEFAULT_SESSION	= 'auth_user_id,auth_role_id,auth_backend,lastController,lastAction';

	/** @var string[] $keys */
	protected array $keys;

	/** @var string[] $headers */
	protected array $headers;

	/** @var string[] $sessionKeys */
	protected array $sessionKeys;

	/**
	 *	@param		string		$keys			Names of parameters to mask, comma separated, case-insensitive, with * as wildcard
	 *	@param		string		$headers		Names of headers to mask, comma separated, additional to names matching the keys
	 *	@param		string		$sessionKeys	Names of session values to keep readable, comma separated, all others are masked
	 */
	public function __construct( string $keys = self::DEFAULT_KEYS, string $headers = self::DEFAULT_HEADERS, string $sessionKeys = self::DEFAULT_SESSION )
	{
		$this->keys			= self::split( strtolower( $keys ) );
		$this->headers		= self::split( strtolower( $headers ) );
		$this->sessionKeys	= self::split( $sessionKeys );
	}

	/**
	 *	Indicates whether values having this name are sensitive.
	 *	Supports names of nested parameters, like user[password].
	 *	@param		int|string		$name
	 *	@return		bool
	 */
	public function isSensitive( int|string $name ): bool
	{
		if( is_int( $name ) )
			return FALSE;
		foreach( preg_split( '/[\[\]]+/', strtolower( $name ), -1, PREG_SPLIT_NO_EMPTY ) ?: [] as $part ){
			$part	= ltrim( str_replace( ['-', '.', ' '], '_', $part ), '_' );
			foreach( $this->keys as $key )
				if( fnmatch( $key, $part ) )
					return TRUE;
		}
		return FALSE;
	}

	/**
	 *	Masks values of sensitive names, recursively.
	 *	@param		array		$data
	 *	@return		array
	 */
	public function maskArray( array $data ): array
	{
		foreach( $data as $key => $value ){
			if( $this->isSensitive( $key ) )
				$data[$key]	= self::maskValue( $value );
			else if( is_array( $value ) )
				$data[$key]	= $this->maskArray( $value );
			else if( is_object( $value ) )
				$data[$key]	= $this->maskArray( get_object_vars( $value ) );
			else if( is_string( $value ) )
				$data[$key]	= $this->maskString( $value );
		}
		return $data;
	}

	/**
	 *	Masks all values, for example of cookies.
	 *	@param		array		$data
	 *	@param		string[]	$except		Names of values to keep
	 *	@return		array
	 */
	public function maskAll( array $data, array $except = [] ): array
	{
		foreach( $data as $key => $value )
			if( !in_array( (string) $key, $except, TRUE ) )
				$data[$key]	= self::maskValue( $value );
		return $data;
	}

	/**
	 *	Masks raw content of request or response: JSON or URL encoded form data.
	 *	Content of other types is replaced completely, if it contains a sensitive name.
	 *	@param		string|NULL		$content
	 *	@return		string|NULL
	 */
	public function maskContent( ?string $content ): ?string
	{
		if( NULL === $content || '' === trim( $content ) )
			return $content;

		$json	= json_decode( $content, TRUE );
		if( is_array( $json ) )
			return $this->maskJson( $content, $json );

		if( 1 === preg_match( '/^[^\s=&<>{}"]+=[^\s<>"]*$/', trim( $content ) ) )
			return $this->maskQuery( $content );

		foreach( preg_split( '/[^a-z0-9_\-]+/', strtolower( $content ), -1, PREG_SPLIT_NO_EMPTY ) ?: [] as $word )
			if( $this->isSensitive( $word ) )
				return self::MASK.' ('.strlen( $content ).' bytes)';
		return $content;
	}

	/**
	 *	Masks values of rendered header lines, like "Cookie: sid=123".
	 *	@param		string[]		$headers
	 *	@return		string[]
	 */
	public function maskHeaders( array $headers ): array
	{
		return array_map( function( string $header ): string{
			[$name, $value]	= array_pad( explode( ':', $header, 2 ), 2, '' );
			if( in_array( strtolower( trim( $name ) ), $this->headers, TRUE ) || $this->isSensitive( trim( $name ) ) )
				return $name.': '.self::MASK;
			return $name.':'.$this->maskUrl( $value );
		}, $headers );
	}

	/**
	 *	Masks all session values, except for those configured to stay readable.
	 *	@param		array		$data
	 *	@return		array
	 */
	public function maskSession( array $data ): array
	{
		return $this->maskAll( $data, $this->sessionKeys );
	}

	/**
	 *	Hashes session ID: requests of a session can be related, but session cannot be taken over.
	 *	@param		string		$sessionId
	 *	@return		string
	 */
	public function maskSessionId( string $sessionId ): string
	{
		return '' === $sessionId ? '' : hash( 'sha256', $sessionId );
	}

	/**
	 *	Masks sensitive parameters and password within a URL.
	 *	@param		string		$url
	 *	@return		string
	 */
	public function maskUrl( string $url ): string
	{
		$url	= preg_replace( '@(://[^/?#:\s]*):[^/?#\s]*\@@', '$1:'.self::MASK.'@', $url ) ?? self::MASK;
		if( !str_contains( $url, '?' ) )
			return $url;
		[$path, $query]	= explode( '?', $url, 2 );
		return $path.'?'.$this->maskQuery( $query );
	}

	//  --  PROTECTED  --  //

	protected function maskJson( string $content, array $data ): string
	{
		$masked	= $this->maskArray( $data );
		if( $masked === $data )
			return $content;
		return json_encode( $masked, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES ) ?: self::MASK;
	}

	protected function maskQuery( string $query ): string
	{
		$pairs	= explode( '&', $query );
		foreach( $pairs as $nr => $pair ){
			[$name, $value]	= array_pad( explode( '=', $pair, 2 ), 2, '' );
			if( '' !== $value && $this->isSensitive( urldecode( $name ) ) )
				$pairs[$nr]	= $name.'='.self::MASK;
			else if( '' !== $value ){
				$decoded	= urldecode( $value );
				$masked		= $this->maskString( $decoded );
				if( $masked !== $decoded )
					$pairs[$nr]	= $name.'='.urlencode( $masked );
			}
		}
		return join( '&', $pairs );
	}

	/**
	 *	Masks within strings: JSON objects, URLs with parameters and command line options (--password=...).
	 */
	protected function maskString( string $value ): string
	{
		if( 1 === preg_match( '/^\s*[\[{]/', $value ) ){
			$json	= json_decode( $value, TRUE );
			if( is_array( $json ) )
				return $this->maskJson( $value, $json );
		}
		if( 1 === preg_match( '/^-{1,2}([^=\s]+)=./s', $value, $matches ) && $this->isSensitive( $matches[1] ) )
			return explode( '=', $value, 2 )[0].'='.self::MASK;
		if( 1 === preg_match( '@^([a-z][a-z0-9+.\-]*://|\.?/|[^\s?]+\?[^\s=]+=)\S*$@i', $value ) )
			return $this->maskUrl( $value );
		return $value;
	}

	protected static function maskValue( mixed $value ): mixed
	{
		return in_array( $value, [NULL, '', []], TRUE ) ? $value : self::MASK;
	}

	/**
	 *	@return		string[]
	 */
	protected static function split( string $list ): array
	{
		return preg_split( '/\s*,\s*/', trim( $list ), -1, PREG_SPLIT_NO_EMPTY ) ?: [];
	}
}
