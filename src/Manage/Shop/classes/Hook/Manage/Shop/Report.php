<?php
use CeusMedia\HydrogenFramework\Hook;

class Hook_Manage_Shop_Report extends Hook
{
	public function onRegisterTab(): void
	{
		if( !$this->env->getAcl()->has( 'manage/shop/report', 'index' ) )
			return;
		$words	= $this->env->getLanguage()->getWords( 'manage/shop' );
		$this->context->registerTab( 'report', $words['tabs']['reports'], 8 );
	}
}
