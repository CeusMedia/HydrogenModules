<?php

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\FS\File\Backup as FileBackup;
use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\FS\File\Writer as FileWriter;
use CeusMedia\Common\Net\HTTP\Request;
use CeusMedia\Common\UI\HTML\Exception\View as HtmlExceptionView;
use CeusMedia\Common\XML\Element as XmlElement;
use CeusMedia\HydrogenFramework\Controller;

class Controller_Admin_Config extends Controller
{
	protected Request $request;
	protected Dictionary $session;
	protected string $filterPrefix	= 'filter_admin_config_';

	/*	public function direct()
	{
		$words		= (object) $this->getWords( 'msg' );
		$request	= $this->env->getRequest();
		$modules	= $this->env->getModules()->getAll();

		$versions	= [];
		foreach( array_keys( $modules ) as $moduleId ){
			$fileName	= "config/modules/".$moduleId.".xml";
			$file		= new FileBackup( $fileName );
			$version	= $file->getVersion();
			$version	= is_int( $version ) ? $version + 1 : 0;
			$versions[$moduleId]	= $version;
		}
		$this->addData( 'versions', $versions );
	}*/

	public function filter( $reset = NULL ): void
	{
		if( $reset ){
			$this->session->remove( $this->filterPrefix.'category' );
			$this->session->remove( $this->filterPrefix.'moduleId' );
			$this->session->remove( $this->filterPrefix.'query' );
		}
		if( $this->request->has( 'query' ) )
			$this->session->set( $this->filterPrefix.'query', trim( $this->request->get( 'query', '' ) ) );
		if( $this->request->has( 'category' ) )
			$this->session->set( $this->filterPrefix.'category', trim( $this->request->get( 'category', '' ) ) );
		if( $this->request->has( 'moduleId' ) )
			$this->session->set( $this->filterPrefix.'moduleId', trim( $this->request->get( 'moduleId', '' ) ) );
		if( !$this->session->get( $this->filterPrefix.'category' ) )
			$this->session->remove( $this->filterPrefix.'moduleId' );
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@return		void
	 */
	public function index(): void
	{
		$filterCategory	= $this->session->get( $this->filterPrefix.'category' );
		$filterQuery	= $this->session->get( $this->filterPrefix.'query' );
		$filterModuleId	= $this->session->get( $this->filterPrefix.'moduleId' );

		$foundModules	= $this->env->getModules()->getAll();
		$categories		= [];
		foreach( $foundModules as $module ){
			if( $module->category && $module->config ){
				if( !isset( $categories[$module->category] ) )
					$categories[$module->category]	= 0;
				$categories[$module->category]	+= 1;
			}
		}
		$filteredModules	= $foundModules;

		if( $filterCategory ){
			$modules		= [];
			foreach( $foundModules as $moduleId => $module )
				if( $module->config )
					if( $filterCategory === $module->category )
						$modules[$moduleId]	= $module;
			$filteredModules	= $foundModules	= $modules;
		}
		if( $filterQuery ){
			$modules = array_filter( $foundModules, function( $module ) use ( $filterQuery ){
				return str_contains( $module->title.' '.$module->description, $filterQuery );
			} );
			$filteredModules	= $foundModules	= $modules;
		}
		if( !$filterModuleId && count( $foundModules ) === 1 ){
			$module	= array_slice( array_keys( $foundModules ), 0, 1 );
			$this->restart( 'filter?moduleId='.$module[0], TRUE );
		}

		if( $filterModuleId ){
			if( !array_key_exists( $filterModuleId, $foundModules ) )
				$this->restart( 'filter?moduleId=', TRUE );
			$modules = array_filter( $foundModules, function( $module ) use ( $filterModuleId ){
				return $module->id === $filterModuleId;
			} );
			$foundModules	= $modules;
		}

		$this->addData( 'filterCategory', $this->session->get( $this->filterPrefix.'category' ) );
		$this->addData( 'filterModuleId', $this->session->get( $this->filterPrefix.'moduleId' ) );
		$this->addData( 'categories', $categories );
		$this->addData( 'filteredModules', $filteredModules );
		$this->addData( 'modules', $foundModules );
	}

	/**
	 *	@param		string|NULL		$moduleId
	 *	@return		void
	 */
	public function edit( ?string $moduleId = NULL ): void
	{
		$words		= (object) $this->getWords( 'msg' );
		$request	= $this->env->getRequest();
		$modules	= $this->env->getModules()->getAll();

		if( $moduleId ){
			if( !array_key_exists( $moduleId, $modules ) ){
				$this->env->getMessenger()->noteError( $words->errorInvalidModuleId );
				$this->restart( NULL, TRUE );
			}
			$module		= $modules[$moduleId];

			if( $request->has( 'save' ) ){
				$list	= [];
				foreach( $request->getAll() as $key => $value ){
					if( str_contains( $key, 'password' ) && !strlen( $value ) )
						continue;
					if( substr_count( $key, "|" ) ){
						[$partModuleId, $partKey] = explode( "|", $key );
						$partKey	= preg_replace( "/([a-z0-9])_(\S)/", "\\1.\\2", $partKey );
						if( !isset( $list[$partModuleId] ) )
							$list[$partModuleId]	= [];
						if( preg_match( "@(\r)\n@", $value ) )
							$value	= preg_replace( "@(\r)\n@", ",", $value );
						else if( strlen( $value ) == 0 )
							$value	= NULL;
						$list[$partModuleId][$partKey]	= $value;
					}
				}
				$pairs	= $list[$moduleId];
				$this->configureLocalModule( $moduleId, $pairs );
				$this->env->getMessenger()->noteSuccess( $words->successSaved );
				$this->restart( 'edit/'.$moduleId, TRUE );
				$this->restart( NULL, TRUE );
			}

			$versions	= [];
			$fileName	= "config/modules/".$moduleId.".xml";
			$file		= new FileBackup( $fileName );
			$version	= $file->getVersion();
			$version	= is_int( $version ) ? $version + 1 : 0;
			$versions[]	= $version;
			$this->addData( 'module', $module );
			$this->addData( 'version', $version );
			$this->addData( 'versions', $versions );
		}
		$this->addData( 'moduleId', $moduleId );
	}

	/**
	 *	@param		string		$moduleId
	 *	@return 	void
	 */
	public function restore( string $moduleId ): void
	{
		$fileName	= $this->env->uri.'config/modules/'.$moduleId.'.xml';
		if( file_exists( $fileName ) ){
			$file	= new FileBackup( $fileName );
			$fileVersion	= $file->getVersion();
			if( $fileVersion === NULL ){
				$words		= (object) $this->getWords( 'msg' );
				$this->env->getMessenger()->noteError( $words->errorNoBackup, $moduleId );
				$this->restart( 'module/'.$moduleId, TRUE );
			}
			$file->restore( -1, TRUE );
			$words		= (object) $this->getWords( 'msg' );
			$this->env->getMessenger()->noteSuccess( $words->successRestored, $moduleId );
		}
		if( $this->request->get( 'from' ) )
			$this->restart( $this->request->get( 'from' ) );
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@param		string		$moduleId
	 *	@return		void
	 */
	public function view( string $moduleId ): void
	{
		$words		= (object) $this->getWords( 'msg' );
		$modules	= $this->env->getModules()->getAll();
		if( !array_key_exists( $moduleId, $modules ) ){
			$this->env->getMessenger()->noteError( $words->errorInvalidModuleId );
			$this->restart( NULL, TRUE );
		}
		$module		= $modules[$moduleId];

		$versions	= [];
		$fileName	= "config/modules/".$moduleId.".xml";
		$file		= new FileBackup( $fileName );
		$version	= $file->getVersion();
		$version	= is_int( $version ) ? $version + 1 : 0;
		$versions[]	= $version;
		$this->addData( 'module', $module );
		$this->addData( 'moduleId', $moduleId );
		$this->addData( 'versions', $versions );
	}

	protected function __onInit(): void
	{
		$this->request	= $this->env->getRequest();
		$this->session	= $this->env->getSession();
		$modules	= $this->env->getModules()->getAll();
		$versions	= [];
		foreach( array_keys( $modules ) as $moduleId ){
			$fileName	= "config/modules/".$moduleId.".xml";
			$file		= new FileBackup( $fileName );
			$version	= $file->getVersion();
			$version	= is_int( $version ) ? $version + 1 : 0;
			$versions[$moduleId]	= $version;
		}
		$this->addData( 'modules', $modules );
		$this->addData( 'versions', $versions );
	}

	protected function configureLocalModule( $moduleId, array $pairs ): int
	{
		$fileName	= $this->env->uri.'config/modules/'.$moduleId.'.xml';
		if( !is_writable( $fileName ) )
			throw new RuntimeException( 'Config file of module "'.$moduleId.'" is not writable' );
		try{
			$xml		= FileReader::load( $fileName );
			$tree		= new XmlElement( $xml );
			foreach( $tree->config as $node ){
				$type	= $node->getAttribute( 'type' );
				$value	= $node->getValue();
				if( in_array( $type, array ( "bool", "boolean" ) ) ){
					$value	= in_array( $value, ['1', 'yes', 'true'] ) ? "true" : "false";
				}
				$node->setValue( $value );
			}
			$original	= $tree->asXml();
			foreach( $tree->config as $node ){
				$name	= $node->getAttribute( 'name' );
				$type	= $node->getAttribute( 'type' );
				if( array_key_exists( $name, $pairs ) ){
					if( in_array( $type, array ("bool", "boolean" ) ) ){
						$pairs[$name]	= in_array( $pairs[$name], ['1', 'yes', 'true'] );
						$pairs[$name]	= $pairs[$name] ? "true" : "false";
					}
					$node->setValue( $pairs[$name] );
				}
			}
			if( $original === ( $xmlNew = $tree->asXml() ) )
				return 0;
			$file	= new FileBackup( $fileName );
			$file->store();

			@unlink( "config/modules.cache.serial" );
			return FileWriter::save( $fileName, $xmlNew );
		}
		catch( Exception $e ){
			$this->env->getMessenger()->noteError( $e->getMessage() );
			$this->env->getMessenger()->noteNotice( HtmlExceptionView::render( $e ) );
			return 0;
		}
	}
}
