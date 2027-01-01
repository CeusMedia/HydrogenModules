<?php

use CeusMedia\HydrogenFramework\Model;

class Controller_Manage_Shop_Order extends Controller_Manage_Shop
{
	public function edit( $orderId ): void
	{
		$words	= (object) $this->getWords( 'msg' );
		$order	= $this->logicShop->getOrder( $orderId, TRUE );
		if( !$order ){
			$this->env->getMessenger()->noteError( $words->errorInvalidOrderId );
			$this->restart( NULL, TRUE );
		}
		foreach( $order->positions as $nr => $position ){
			$bridgeId	= (int) $position->bridgeId;
			$bridge		= $this->logicBridge->getBridgeObject( $position->bridgeId );
			$order->positions[$nr]->bridge	= $this->logicBridge->getBridge( $position->bridgeId );
			if( $bridge->check( $position->articleId, FALSE ) ){
				$order->positions[$nr]->article	= $this->logicBridge->getArticle( $bridgeId, $position->articleId );
			}
			else{
				$this->messenger->noteNotice( $words->noticeArticlesRemoved );
				unset( $order->positions[$nr] );
			}
		}
		$this->addData( 'order', $order );
	}

	public function filter( $reset = FALSE ): void
	{
		$sessionPrefix	= 'module.manage_shop_order.filter.';
		$this->session->set( $sessionPrefix.'customer', trim( $this->request->get( 'customer' ) ) );
		$this->session->set( $sessionPrefix.'status', $this->request->get( 'status' ) );
		$this->session->set( $sessionPrefix.'order', $this->request->get( 'order' ) );
		if( $reset ){
 			$this->session->remove( $sessionPrefix.'customer' );
			$this->session->remove( $sessionPrefix.'status' );
			$this->session->remove( $sessionPrefix.'order' );
		}
		$this->restart( NULL, TRUE );
	}

	public function index( $pageNr = 0 ): void
	{
		$filters	= $this->session->getAll( 'module.manage_shop_order.filter.' );
		$orders		= [];
		$conditions	= [];
		foreach( $filters as $filterKey => $filterValue ){
			switch( $filterKey ){
				case 'customer':
					if( strlen( trim( $filterValue ) ) ){
						$conditions['orderId']	= $this->getOrderIdsByCustomerName( $filterValue ) ?: [0];
					}
					break;
				case 'status':
					$conditions['status']	= $filterValue;
					break;
				case 'order':
					$parts		= explode( ":", $filterValue );
					$orders[$parts[0]]	= strtoupper( $parts[1] );
					break;
			}
		}

		$orders			= $this->logicShop->getOrders( $conditions, $orders, [$pageNr * 15, 15] );
		$customerIds	= [];
		foreach( $orders as $nr => $order ){
			$customerIds[]	= $order->userId;
			$order->positions	= $this->logicShop->getOrderPositions( $order->orderId );
			if( $order->userId || $order->customerId )										//  aborted carts have no customer
				$order->customer	= $this->logicShop->getOrderCustomer( $order->orderId );
		}
//		$customers		= $this->modelCustomer->getAll( ['userId' => $customerIds] );
		$this->addData( 'orders', $orders );
		$this->addData( 'total', $this->logicShop->countOrders( $conditions ) );
		$this->addData( 'pageNr', $pageNr );
		$this->addData( 'filters', $this->session->getAll( 'module.manage_shop_order.filter.' ) );
//		$this->addData( 'customers', $customers );
	}

	public function setPositionStatus( $positionId, $status ): void
	{
		$this->logicShop->setOrderPositionStatus( $positionId, $status );
		$position	= $this->logicShop->getOrderPosition( $positionId );
		$this->restart( 'edit/'.$position->orderId, TRUE );
	}

	public function setStatus( $orderId, $status ): void
	{
		$this->logicShop->setOrderStatus( $orderId, $status );
		$this->restart( 'edit/'.$orderId, TRUE );
	}

	/**
	 *	Finds orders by name of guest customer (stored in addresses) or user account.
	 *	@param		string		$name
	 *	@return		array<int|string>
	 */
	protected function getOrderIdsByCustomerName( string $name ): array
	{
		$modelOrder		= new Model_Shop_Order( $this->env );
		$orderIds		= [];
		$customerIds	= $this->getIdsByName( new Model_Address( $this->env ), 'relationId', $name, ['relationType' => 'customer'] );
		if( [] !== $customerIds )
			$orderIds	= $modelOrder->getAll( ['customerId' => $customerIds], [], [], ['orderId'] );
		$userIds		= $this->getIdsByName( new Model_User( $this->env ), 'userId', $name );
		if( [] !== $userIds )
			$orderIds	= array_merge( $orderIds, $modelOrder->getAll( ['userId' => $userIds], [], [], ['orderId'] ) );
		return array_values( array_unique( $orderIds ) );
	}

	/**
	 *	Finds IDs of entries where each word of given name is part of firstname or surname.
	 *	@param		Model		$model
	 *	@param		string		$idColumn
	 *	@param		string		$name
	 *	@param		array		$conditions		Additional conditions
	 *	@return		array<int|string>
	 */
	protected function getIdsByName( Model $model, string $idColumn, string $name, array $conditions = [] ): array
	{
		$ids	= NULL;
		foreach( preg_split( '/\s+/', trim( $name ) ) as $word ){
			$found	= [];
			foreach( ['firstname', 'surname'] as $column )
				$found	= array_merge( $found, $model->getAll( $conditions + [$column => '%'.$word.'%'], [], [], [$idColumn] ) );
			$ids	= NULL === $ids ? $found : array_intersect( $ids, $found );
		}
		return array_values( array_unique( $ids ) );
	}

	protected function __onInit(): void
	{
		parent::__onInit();
		$this->logicShop	= new Logic_ShopManager( $this->env );
		$this->logicBridge	= new Logic_ShopBridge( $this->env );

		$sessionPrefix		= 'module.manage_shop_order.filter.';
		if( !$this->session->get( $sessionPrefix.'order' ) )
				$this->session->set( $sessionPrefix.'order', 'createdAt:DESC' );
		if( !$this->session->get( $sessionPrefix.'status' ) )
				$this->session->set( $sessionPrefix.'status', [-5, 2, 3, 4, 5] );
	}
}
