<?php

use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger as MessengerResource;

class Controller_Info_Relocation extends Controller
{
	protected MessengerResource $messenger;
	protected Model_Relocation $model;

	/**
	 *	@todo		inform manager
	 */
	public function fail( $id = NULL )
	{
	}

	/**
	 *	@param		?string		$id
	 *	@return		void
	 */
	public function index( ?string $id = NULL ): void
	{
		$words		= (object) $this->getWords( 'index' );				//  load words
		$id			= trim( $id ?? '' );
		if( '' === $id ){														//  no ID given
			$this->messenger->noteError( $words->errorIdMissing );				//  note error
			$this->restart( 'fail/'.$id, TRUE );				//  redirect to fail page
		}
		$relocation	= ctype_digit( $id ) ? $this->model->get( $id ) : NULL;		//  try to get relocation
		if( !$relocation || !Model_Relocation::isValidUrl( $relocation->url ) ){	//  no relocation found for ID or target is not usable
			$this->messenger->noteError( $words->errorIdInvalid );				//  note error
			$this->restart( 'fail/'.$id, TRUE );				//  redirect to fail page
		}
		if( $relocation->status == 0 ){											//  relocation is prepared, only
			$this->messenger->noteError( $words->errorIdPrepared );				//  note error
			$this->restart( 'fail/'.$id, TRUE );				//  redirect to fail page
		}
		if( $relocation->status < 0 ){											//  relocation is deactivated
			$this->messenger->noteError( $words->errorIdOutdated );				//  note error
			$this->restart( 'fail/'.$id, TRUE );				//  redirect to fail page
		}

		$referer	= (string) getEnv( 'HTTP_REFERER' );						//  get request origin
		if( !str_starts_with( $referer, $this->env->url ) )						//  request is from outside
			$this->model->countView( $id );										//  count view and note latest use time

		$status		= (int) $this->moduleConfig->get( 'status' );		//  get HTTP status for redirection
		$this->relocate( $relocation->url, $status );							//  relocate to target
	}

	/**
	 *	@return		void
	 */
	protected function __onInit(): void
	{
		$this->messenger	= $this->env->getMessenger();
		$this->model		= new Model_Relocation( $this->env );
		$this->moduleConfig	= $this->env->getConfig()->getAll( 'module.info_relocation.', TRUE );
	}
}
