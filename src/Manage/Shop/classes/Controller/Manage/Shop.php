<?php

use CeusMedia\Common\ADT\Collection\Dictionary;
use CeusMedia\Common\Net\HTTP\Request as HttpRequest;
use CeusMedia\HydrogenFramework\Controller;
use CeusMedia\HydrogenFramework\Environment\Resource\Messenger as MessengerResource;

class Controller_Manage_Shop extends Controller
{
	protected const SESSION_KEY_TOKEN	= 'manage_shop_token';

	protected HttpRequest $request;
	protected Dictionary $session;
	protected MessengerResource $messenger;

	/**	@var		Logic_ShopManager		$logicShop			Instance of shop logic */
	protected Logic_ShopManager $logicShop;

	/**
	 *	Dashboard: sums of orders, open orders and latest orders.
	 *	@return		void
	 */
	public function index(): void
	{
		$latest		= $this->logicShop->getOrders( ['status' => Logic_ShopManager::STATUSES_COUNTING], ['orderId' => 'DESC'], [0, 5] );
		foreach( $latest as $order )
			$order->customer	= $this->getCustomerOfOrder( $order );
		$this->addData( 'sums', $this->logicShop->getOrderSumsByStatus() );
		$this->addData( 'latest', $latest );
	}

	protected function __onInit(): void
	{
		$this->request		= $this->env->getRequest();
		$this->session		= $this->env->getSession();
		$this->messenger	= $this->env->getMessenger();
		$this->logicShop	= new Logic_ShopManager( $this->env );
		$this->addData( 'token', $this->getToken() );
	}

	/**
	 *	Allows changes by own forms, only.
	 *	@param		string|NULL		$uri		Where to go if request is invalid
	 *	@return		void
	 */
	protected function checkPost( ?string $uri = NULL ): void
	{
		$token	= $this->request->getFromSource( 'token', 'POST' );
		if( $this->request->getMethod()->isPost() && is_string( $token ) && hash_equals( $this->getToken(), $token ) )
			return;
		$this->messenger->noteError( $this->getWords( 'msg', 'manage/shop' )['errorToken'] );
		$this->restart( $uri, TRUE );
	}

	/**
	 *	Returns customer of order, if existing.
	 *	Aborted carts have no customer and user accounts can have been removed.
	 *	@param		object		$order
	 *	@return		object|NULL
	 */
	protected function getCustomerOfOrder( object $order ): ?object
	{
		if( !$order->userId && !$order->customerId )
			return NULL;
		try{
			return $this->logicShop->getOrderCustomer( $order );
		}
		catch( RuntimeException ){																	//  includes range exception
			return NULL;
		}
	}

	protected function getToken(): string
	{
		$token	= $this->session->get( self::SESSION_KEY_TOKEN );
		if( !is_string( $token ) || '' === $token ){
			$token	= bin2hex( random_bytes( 16 ) );
			$this->session->set( self::SESSION_KEY_TOKEN, $token );
		}
		return $token;
	}
}
