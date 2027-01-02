<?php

use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\View;

class View_Manage_Shop extends View
{
	public static function escape( string|int|float|NULL $text ): string
	{
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}

	public static function formatPrice( float|string|NULL $price, int $decimals = 2 ): string
	{
		return number_format( (float) $price, $decimals, ',', '.' ).'&nbsp;&euro;';
	}

	/**
	 *	Returns name or institution of customer, not escaped.
	 *	@param		object|NULL		$customer		User or customer with addresses
	 *	@return		string							Empty if nothing is known about customer
	 */
	public static function getCustomerName( ?object $customer ): string
	{
		foreach( [$customer?->addressDelivery ?? NULL, $customer?->addressBilling ?? NULL, $customer] as $source ){
			$name	= join( ', ', array_filter( [trim( $source->surname ?? '' ), trim( $source->firstname ?? '' )] ) );
			$name	= $name ?: trim( $source->institution ?? '' );
			if( '' !== $name )
				return $name;
		}
		return trim( $customer->username ?? '' );
	}

	public static function renderTabs( Environment $env, $current = 0 ): string
	{
		$tabs	= new View_Helper_Navigation_Bootstrap_Tabs( $env );
		$tabs->setBasePath( './manage/shop/' );
		$env->getModules()->callHook( "ManageShop", "registerTabs", $tabs/*, $data*/ );	//  call tabs to be registered
		return $tabs->renderTabs( $current );
	}

	public function index(): void
	{
	}

	protected function __onInit(): void
	{
		$this->env->getPage()->addCommonStyle( 'module.manage.shop.css' );
	}
}
