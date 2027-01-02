<?php
declare(strict_types=1);

/**
 *	Reads and changes routes stored in an XML file.
 *	The XML file is changed in place to keep comments, order and attributes unknown to the editor.
 */
class Logic_Server_Router_Source_Xml implements Logic_Server_Router_Source
{
	/**	Path of file, relative to application */
	public const FILE_NAME		= 'config/routes.xml';									//  @todo get config path from app base config (config.ini)

	/**	Values of attribute "ajax", enabling a route for AJAX requests */
	protected const VALUES_YES	= ['yes', 'on', '1'];

	protected string $fileName;

	/**
	 *	@param		string		$fileName		Path of XML file, which may be missing
	 */
	public function __construct( string $fileName = self::FILE_NAME )
	{
		$this->fileName	= $fileName;
	}

	public function add( Entity_Route $route ): void
	{
		$document	= $this->loadDocument();
		$root		= $document->documentElement;
		$node		= $document->createElement( 'route' );
		foreach( ['source', 'target'] as $key ){
			$node->appendChild( $document->createTextNode( "\n\t\t" ) );
			$node->appendChild( $document->createElement( $key ) );
		}
		$node->appendChild( $document->createTextNode( "\n\t" ) );
		if( NULL === $root->lastChild || !str_ends_with( $root->lastChild->textContent, "\n" ) )
			$root->appendChild( $document->createTextNode( "\n" ) );
		$root->appendChild( $document->createTextNode( "\t" ) );
		$root->appendChild( $node );
		$root->appendChild( $document->createTextNode( "\n" ) );
		$this->applyDataToNode( $node, $route->getData(), TRUE );
		$this->saveDocument( $document );
	}

	public function edit( int|string $id, array $data ): void
	{
		$document	= $this->loadDocument();
		if( $this->applyDataToNode( $this->getNode( $document, $id ), $data ) )
			$this->saveDocument( $document );
	}

	public function getAll( bool $activeOnly = FALSE ): array
	{
		$list	= [];
		foreach( $this->getNodes( $this->loadDocument() ) as $id => $node ){
			$route	= $this->createRoute( $node, $id );
			if( !$activeOnly || $route->isActive() )
				$list[$id]	= $route;
		}
		return $list;
	}

	public function remove( int|string $id ): void
	{
		$document	= $this->loadDocument();
		$node		= $this->getNode( $document, $id );
		$previous	= $node->previousSibling;
		if( $previous instanceof DOMText && '' === trim( $previous->textContent ) )
			$previous->remove();
		$node->remove();
		$this->saveDocument( $document );
	}

	/**
	 *	Writes changed values, only. Returns whether anything has been changed.
	 *	@param		DOMElement	$node
	 *	@param		array		$data
	 *	@param		bool		$force		Write unchanged values, too
	 *	@return		bool
	 */
	protected function applyDataToNode( DOMElement $node, array $data, bool $force = FALSE ): bool
	{
		$changed	= FALSE;
		foreach( ['status', 'regex', 'code'] as $key ){
			if( !array_key_exists( $key, $data ) )
				continue;
			if( !$force && (int) $node->getAttribute( $key ) === (int) $data[$key] )
				continue;
			$node->setAttribute( $key, (string) (int) $data[$key] );
			$changed	= TRUE;
		}
		if( array_key_exists( 'title', $data ) && $node->getAttribute( 'title' ) !== $data['title'] ){
			if( '' === $data['title'] )
				$node->removeAttribute( 'title' );
			else
				$node->setAttribute( 'title', $data['title'] );
			$changed	= TRUE;
		}
		if( array_key_exists( 'methods', $data ) )
			if( $this->createRoute( $node )->getMethods( TRUE ) !== Entity_Route::fromArray( $data )->getMethods( TRUE ) ){
				if( '' === $data['methods'] )
					$node->removeAttribute( 'methods' );
				else
					$node->setAttribute( 'methods', $data['methods'] );
				$changed	= TRUE;
			}
		if( array_key_exists( 'ajax', $data ) )
			if( (bool) $this->createRoute( $node )->ajax !== (bool) $data['ajax'] ){
				if( $data['ajax'] )
					$node->setAttribute( 'ajax', '1' );
				else
					$node->removeAttribute( 'ajax' );
				$changed	= TRUE;
			}
		foreach( ['source', 'target'] as $key ){
			if( !array_key_exists( $key, $data ) )
				continue;
			$child	= $this->getChild( $node, $key );
			if( ( $child->textContent ?? '' ) === $data[$key] )
				continue;
			$child	??= $node->appendChild( $node->ownerDocument->createElement( $key ) );
			$child->textContent	= (string) $data[$key];
			$changed	= TRUE;
		}
		return $changed;
	}

	protected function createRoute( DOMElement $node, int|string|NULL $id = NULL ): Entity_Route
	{
		return Entity_Route::fromArray( [
			'routeId'	=> $id,
			'source'	=> $this->getChild( $node, 'source' )?->textContent,
			'target'	=> $this->getChild( $node, 'target' )?->textContent,
			'status'	=> $node->getAttribute( 'status' ),
			'regex'		=> $node->getAttribute( 'regex' ),
			'code'		=> $node->getAttribute( 'code' ),
			'title'		=> $node->getAttribute( 'title' ),
			'methods'	=> $node->getAttribute( 'methods' ),
			'ajax'		=> in_array( $node->getAttribute( 'ajax' ), self::VALUES_YES, TRUE ),
		] );
	}

	protected function getChild( DOMElement $node, string $name ): ?DOMElement
	{
		foreach( $node->childNodes as $child )
			if( $child instanceof DOMElement && $name === $child->nodeName )
				return $child;
		return NULL;
	}

	/**
	 *	@throws		RuntimeException		if route is not existing (anymore)
	 */
	protected function getNode( DOMDocument $document, int|string $id ): DOMElement
	{
		return $this->getNodes( $document )[$id] ?? throw new RuntimeException( 'Route not found: '.$id );
	}

	/**
	 *	Returns map of route nodes by ID.
	 *	The ID contains position and content, so equal sources are distinct and an outdated ID will not hit another route.
	 *	@return		array<string,DOMElement>
	 */
	protected function getNodes( DOMDocument $document ): array
	{
		$list	= [];
		$nr		= 0;
		foreach( $document->documentElement->childNodes as $node )
			if( $node instanceof DOMElement && 'route' === $node->nodeName )
				$list['r'.md5( ( $nr++ ).':'.$this->getChild( $node, 'source' )?->textContent )]	= $node;
		return $list;
	}

	/**
	 *	@throws		RuntimeException		if file is not readable or not valid
	 */
	protected function loadDocument(): DOMDocument
	{
		$document	= new DOMDocument( '1.0', 'UTF-8' );
		if( !file_exists( $this->fileName ) ){
			$document->appendChild( $document->createElement( 'routes' ) );
			return $document;
		}
		$useErrors	= libxml_use_internal_errors( TRUE );
		$content	= (string) file_get_contents( $this->fileName );
		$isLoaded	= '' !== $content && $document->loadXML( $content, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $useErrors );
		if( !$isLoaded )
			throw new RuntimeException( 'Invalid XML file: '.$this->fileName );
		return $document;
	}

	/**
	 *	Writes into existing file, since it can be a symbolic link.
	 *	@throws		RuntimeException		if writing failed
	 */
	protected function saveDocument( DOMDocument $document ): void
	{
		$xml	= (string) $document->saveXML( NULL, LIBXML_NOEMPTYTAG );
		if( '' === $xml || strlen( $xml ) !== @file_put_contents( $this->fileName, $xml, LOCK_EX ) )
			throw new RuntimeException( 'XML file is not writable: '.$this->fileName );
	}
}
