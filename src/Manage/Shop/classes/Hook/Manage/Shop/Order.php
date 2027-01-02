<?php
use CeusMedia\HydrogenFramework\Hook;

class Hook_Manage_Shop_Order extends Hook
{
	public function onRegisterTab(): void
	{
		if( !$this->env->getAcl()->has( 'manage/shop/order', 'index' ) )
			return;
		$words	= $this->env->getLanguage()->getWords( 'manage/shop' );
		$this->context->registerTab( 'order', $words['tabs']['orders'], 1 );
	}
}
