<?php

class View_Manage_Shop_Shipping extends View_Manage_Shop
{
	public function index(): void
	{
		$this->env->getPage()->js->addModuleFile( 'module.manage.shop.js' );
	}
}
