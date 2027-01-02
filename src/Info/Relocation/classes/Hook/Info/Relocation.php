<?php

use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\Hook;

class Hook_Info_Relocation extends Hook
{
	/**
	 *	Adds route for short URLs to the source used by the router, if missing.
	 *	A route is not added again, if it has been changed or deactivated.
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function onPageApplyModulesCheckShortcutRoute(): void
	{
		if( !$this->env->getModules()->has( 'Server_Router' ) )							//  router module is NOT installed
			return;

		$config	= $this->env->getConfig()->getAll( 'module.info_relocation.', TRUE );	//  shortcut config
		if( !$config->get( 'shortcut' ) )														//  shortcut is NOT enabled
			return;

		$route	= Entity_Route::fromArray( [
			'status'	=> 1,																		//  ... as active
			'regex'		=> 1,																		//  ... as regular expression
			'code'		=> $config->get( 'shortcut.code' ),									//  ... with HTTP code
			'source'	=> $config->get( 'shortcut.source' ),									//  ... with source pattern
			'target'	=> $config->get( 'shortcut.target' ),									//  ... with target pattern
		] );
		try{
			$source	= Logic_Server_Router::getInstance( $this->env )->getSource();
			if( NULL === $source )																//  this is the administration, only
				return;
			foreach( $source->getAll() as $existing )
				if( $existing->target === $route->target || $existing->source === $route->source )	//  shortcut route is already set up
					return;
			$source->add( $route );
		}
		catch( Exception $e ){																	//  pages must work without shortcut, too
			$this->env->getLog()?->log( 'error', 'Info:Relocation: Adding route for shortcut failed: '.$e->getMessage() );
		}
	}
}
