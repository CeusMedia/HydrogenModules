<?php
use CeusMedia\HydrogenFramework\Hook;

class Hook_Manage_Shop_Shipping extends Hook
{
	public function onRegisterTab(): void
	{
		if( !$this->env->getModules()->has( 'Resource_Shop_Shipping' ) || !$this->env->getAcl()->has( 'manage/shop/shipping', 'index' ) )
			return;
		$words	= $this->env->getLanguage()->getWords( 'manage/shop' );
		$this->context->registerTab( 'shipping', $words['tabs']['shipping'], 6 );
	}
}
