<?php

use CeusMedia\HydrogenFramework\Controller\Ajax as AjaxController;

class Controller_Ajax_Auth extends AjaxController
{
//	protected $config;
//	protected $request;
//	protected $session;
//	protected $logic;
//	protected $moduleConfig;

	public function isAuthenticated()
	{
		$userId	= $this->session->get( Logic_Authentication::$sessionKeyAuthUserId );
		$this->respondData( [
			'result'	=> $this->session->has( Logic_Authentication::$sessionKeyAuthUserId ),
			'userId'	=> $userId ?? 0,
		] );
	}

	/**
	 *	@deprecated		use isAuthenticated instead
	 *	@todo			to be removed
	 */
	public function refreshSession()
	{
		$this->isAuthenticated();
	}

	protected function __onInit(): void
	{
//		$this->config		= $this->env->getConfig();
//		$this->request		= $this->env->getRequest();
//		$this->session		= $this->env->getSession();
//		$this->logic		= $this->env->getLogic()->get( 'Authentication' );
//		$this->moduleConfig	= $this->env->getConfig()->getAll( 'module.resource_authentication.', TRUE );
	}
}
