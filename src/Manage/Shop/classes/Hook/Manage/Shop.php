<?php
use CeusMedia\HydrogenFramework\Hook;

class Hook_Manage_Shop extends Hook
{
	public function onRegisterTab(): void
	{
		if( !$this->env->getAcl()->has( 'manage/shop', 'index' ) )
			return;
		$words	= $this->env->getLanguage()->getWords( 'manage/shop' );
		$this->context->registerTab( '', $words['tabs']['dashboard'], 0 );
	}
}
