<?php

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\Net\HTTP\Download as HttpDownload;
use CeusMedia\Common\Net\HTTP\Request;
use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger;

class Controller_Manage_Relocation extends Controller
{
	protected const SESSION_KEY_TOKEN	= 'manage_relocation_token';

	protected Model_Relocation $model;
	protected Messenger $messenger;
	protected Request $request;
	protected Dictionary $session;
	protected string $filterSessionPrefix		= 'filter-manage-relocation-';
	protected Logic_Frontend $frontend;

	/**
	 *	@return		void
	 */
	public function add(): void
	{
		$data	= $this->getRelocationDataFromRequest();
		if( $this->request->has( 'save' ) ){
			$this->checkPost( 'add' );
			if( $this->validate( $data ) ){
				$relocationId	= $this->model->add( $data + ['createdAt' => time()] );
				$this->messenger->noteSuccess( $this->getWords( 'msg' )['successAdded'], $this->escape( $data['title'] ) );
				$this->restart( 'edit/'.$relocationId, TRUE );
			}
		}
		$this->addData( 'relocation', (object) $data );
	}

	/**
	 *	@param		string		$relocationId
	 *	@return		void
	 */
	public function edit( string $relocationId ): void
	{
		$relocation	= $this->checkRelocation( $relocationId );
		$words		= (object) $this->getWords( 'msg' );

		if( $this->request->has( 'save' ) ){
			$this->checkPost( 'edit/'.$relocationId );
			$data	= $this->getRelocationDataFromRequest();
			if( $this->validate( $data, $relocationId ) ){
				$this->model->edit( $relocationId, $data );
				$this->messenger->noteSuccess( $words->successEdited, $this->escape( $data['title'] ) );
				$this->restart( NULL, TRUE );
			}
			$relocation	= (object) array_merge( (array) $relocation, $data );						//  keep input to be corrected
		}

		if( $relocation->status < 0 )
			$this->messenger->noteNotice( $words->noteDeactivated );
		else if( $relocation->status < 1 )
			$this->messenger->noteNotice( $words->notePrepared );

		$this->addData( 'relocation', $relocation );
		$this->addData( 'urlService', $this->frontend->getUrl().'info/relocation/'.$relocationId );
		$this->addData( 'urlShortcut', $this->getShortcutUrl( $relocationId ) );
	}

	/**
	 *	Sends filtered relocations as CSV file.
	 *	@return		void
	 */
	public function export(): void
	{
		$data	= $this->model->getAll( $this->getConditions(), $this->getOrders() );
		$states	= $this->getWords( 'states' );
		$wordsExport	= (object) $this->getWords( 'export' );
		$keys	= [
			'relocationId'	=> $wordsExport->headId,
			'status'		=> $wordsExport->headStatus,
			'views'			=> $wordsExport->headViews,
			'usedAt'		=> $wordsExport->headUsedAt,
			'title'			=> $wordsExport->headTitle,
			'url'			=> $wordsExport->headUrl
		];
		$lines  = [join( ';', $keys )];
		foreach( $data as $line ){
			$row	= [];
			foreach( array_keys( $keys ) as $key ){
				$value	= $line->$key;
				if( 'status' === $key )
					$value	= $states[$value] ?? $value;
				else if( 'usedAt' === $key )
					$value	= (int) $value > 0 ? date( 'Y-m-d', (int) $value ) : '';
				$row[]	= $this->escapeCsv( (string) $value );
			}
			$lines[]	= join( ';', $row );
		}
		$csv	= join( "\r\n", $lines );

		$fileName	= 'Export_'.date( 'Y-m-d_H-i-s' ).'.csv';
		HttpDownload::sendString( $csv, $fileName, TRUE );
	}

	/**
	 *	@param		$reset
	 *	@return		void
	 */
	public function filter( $reset = NULL ): void
	{
		$filterKeys	= ['id', 'status', 'title', 'orderColumn', 'orderDirection'];
		foreach( $filterKeys as $key ){
			if( $reset || $this->request->has( 'filter' ) )											//  form does not send empty selections
				$this->session->remove( $this->filterSessionPrefix.$key );
			if( $this->request->has( $key ) )
				$this->session->set( $this->filterSessionPrefix.$key, $this->request->get( $key ) );
		}
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@param		int		$page
	 *	@return		void
	 */
	public function index( int $page = 0 ): void
	{
		$conditions	= $this->getConditions();
		$orders		= $this->getOrders();
		$page		= max( 0, $page );

		$limit	= 10;
		$limits	= [$page * $limit, $limit];

		$this->addData( 'limit', $limit );
		$this->addData( 'page', $page );
		$this->addData( 'total', $this->model->count() );
		$this->addData( 'count', $this->model->count( $conditions ) );
		$this->addData( 'relocations', $this->model->getAll( $conditions, $orders, $limits ) );
		$this->addData( 'filterId', $this->getFilter( 'id' ) );
		$this->addData( 'filterStatus', $this->getFilter( 'status' ) );
		$this->addData( 'filterTitle', $this->getFilter( 'title' ) );
		$this->addData( 'filterOrderColumn', key( $orders ) );
		$this->addData( 'filterOrderDirection', current( $orders ) );
	}

	/**
	 *	@param		string		$relocationId
	 *	@param		$status
	 *	@return		void
	 */
	public function setStatus( string $relocationId, $status ): void
	{
		$this->checkPost();
		$this->checkRelocation( $relocationId );
		if( array_key_exists( (string) $status, $this->getWords( 'states' ) ) )
			$this->model->edit( $relocationId, ['status' => (int) $status] );
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@param		string		$relocationId
	 *	@return		void
	 */
	public function remove( string $relocationId ): void
	{
		$this->checkPost();
		$words		= (object) $this->getWords( 'msg' );
		$relocation	= $this->checkRelocation( $relocationId );
		$this->model->remove( $relocationId );
		$this->messenger->noteSuccess( $words->successRemoved, $this->escape( $relocation->title ) );
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@return		void
	 */
	protected function __onInit(): void
	{
		$this->model		= new Model_Relocation( $this->env );
		$this->messenger	= $this->env->getMessenger();
		$this->request		= $this->env->getRequest();
		$this->session		= $this->env->getSession();

		$this->frontend		= Logic_Frontend::getInstance( $this->env );
		$this->addData( 'token', $this->getToken() );
	}

	/**
	 *	Allows changes by own forms, only.
	 *	@param		string|NULL		$uri		Where to go if request is invalid
	 *	@return		void
	 */
	protected function checkPost( ?string $uri = NULL ): void
	{
		$token	= $this->request->getFromSource( 'token', 'POST' );
		if( $this->request->getMethod()->isPost() && is_string( $token ) && hash_equals( $this->getToken(), $token ) )
			return;
		$this->messenger->noteError( $this->getWords( 'msg' )['errorToken'] );
		$this->restart( $uri, TRUE );
	}

	/**
	 *	@param		string		$relocationId
	 *	@return		object
	 */
	protected function checkRelocation( string $relocationId ): object
	{
		$words		= (object) $this->getWords( 'msg' );
		$relocation	= ctype_digit( $relocationId ) ? $this->model->get( $relocationId ) : NULL;
		if( !$relocation ){
			$this->messenger->noteError( $words->errorIdInvalid );
			$this->restart( NULL, TRUE );
		}
		return $relocation;
	}

	protected function escape( string $text ): string
	{
		return htmlentities( $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 *	Quotes a value and avoids being executed as formula by spreadsheet applications.
	 */
	protected function escapeCsv( string $value ): string
	{
		if( 1 === preg_match( '/^[=+\-@\t\r]/', $value ) )
			$value	= "'".$value;
		return '"'.str_replace( '"', '""', $value ).'"';
	}

	/**
	 *	@return		array		Map of conditions by current filters
	 */
	protected function getConditions(): array
	{
		$filterId		= $this->getFilter( 'id' );
		$filterStatus	= $this->getFilter( 'status' );
		$filterTitle	= $this->getFilter( 'title' );
		if( $filterId )
			return ['relocationId' => (int) $filterId];
		$conditions		= [];
		if( $filterStatus )
			$conditions['status']	= array_map( 'intval', (array) $filterStatus );
		if( is_string( $filterTitle ) && '' !== $filterTitle )
			$conditions['title']	= '%'.$filterTitle.'%';
		return $conditions;
	}

	protected function getFilter( string $key ): array|string|NULL
	{
		return $this->session->get( $this->filterSessionPrefix.$key );
	}

	/**
	 *	@return		array<string,string>		Map of one column and its direction
	 */
	protected function getOrders(): array
	{
		$column		= $this->getFilter( 'orderColumn' );
		$direction	= $this->getFilter( 'orderDirection' );
		if( !in_array( $column, ['relocationId', 'title', 'views', 'usedAt'], TRUE ) )
			$column	= 'relocationId';
		if( !in_array( $direction, ['asc', 'desc'], TRUE ) )
			$direction	= 'asc';
		return [$column => $direction];
	}

	protected function getRelocationDataFromRequest(): array
	{
		$data	= [];
		foreach( ['status', 'title', 'url'] as $key ){
			$value		= $this->request->get( $key );
			$data[$key]	= is_string( $value ) ? trim( $value ) : '';
		}
		$data['status']	= (int) $data['status'];
		return $data;
	}

	/**
	 *	Returns short URL if enabled in frontend.
	 *	The path is taken from the beginning of the configured pattern and is used only if it is matching this pattern.
	 *	@param		string		$relocationId
	 *	@return		string|NULL
	 */
	protected function getShortcutUrl( string $relocationId ): ?string
	{
		$config		= $this->frontend->getModuleConfigValues( 'Info_Relocation' );
		$isEnabled	= in_array( strtolower( $config['shortcut'] ?? '' ), ['yes', 'true', '1'], TRUE );
		$pattern	= $config['shortcut.source'] ?? '';
		if( !$isEnabled || 1 !== preg_match( '/^[^a-z0-9\\\\\s]\^?([^(]*)\(/i', $pattern, $matches ) )
			return NULL;
		$path		= stripslashes( $matches[1] ).$relocationId;
		return 1 === @preg_match( $pattern, $path ) ? $this->frontend->getUrl().$path : NULL;
	}

	protected function getToken(): string
	{
		$token	= $this->session->get( self::SESSION_KEY_TOKEN );
		if( !is_string( $token ) || '' === $token ){
			$token	= bin2hex( random_bytes( 16 ) );
			$this->session->set( self::SESSION_KEY_TOKEN, $token );
		}
		return $token;
	}

	/**
	 *	Checks data and notes errors.
	 *	@param		array			$data				Map of status, title and url
	 *	@param		string|NULL		$relocationId		ID of relocation to change, if existing
	 *	@return		bool
	 */
	protected function validate( array $data, ?string $relocationId = NULL ): bool
	{
		$words	= (object) $this->getWords( 'msg' );
		$errors	= [];
		if( '' === $data['title'] || mb_strlen( $data['title'], 'UTF-8' ) > 100 )
			$errors[]	= $words->errorTitleInvalid;
		else if( $this->model->isUsed( 'title', $data['title'], $relocationId ) )
			$errors[]	= sprintf( $words->errorTitleAlreadyExists, $this->escape( $data['title'] ) );
		if( mb_strlen( $data['url'], 'UTF-8' ) > 255 || !Model_Relocation::isValidUrl( $data['url'] ) )
			$errors[]	= $words->errorUrlInvalid;
		else if( $this->model->isUsed( 'url', $data['url'], $relocationId ) )
			$errors[]	= sprintf( $words->errorUrlAlreadyExists, $this->escape( $data['url'] ) );
		if( !array_key_exists( $data['status'], $this->getWords( 'states' ) ) )
			$errors[]	= $words->errorStatusInvalid;
		foreach( $errors as $error )
			$this->messenger->noteError( $error );
		return [] === $errors;
	}
}
