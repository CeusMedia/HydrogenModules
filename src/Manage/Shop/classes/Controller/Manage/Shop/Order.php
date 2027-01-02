<?php

class Controller_Manage_Shop_Order extends Controller_Manage_Shop
{
	protected const DEFAULT_ORDER		= 'createdAt:DESC';
	protected const DEFAULT_STATUSES	= [
		Model_Shop_Order::STATUS_COMPLAINED,
		Model_Shop_Order::STATUS_ORDERED,
		Model_Shop_Order::STATUS_PAYED,
		Model_Shop_Order::STATUS_PARTLY_DELIVERED,
		Model_Shop_Order::STATUS_DELIVERED,
	];
	protected const LIMIT				= 15;

	protected string $filterSessionPrefix	= 'module.manage_shop_order.filter.';

	/**
	 *	@param		string		$orderId
	 *	@return		void
	 */
	public function edit( $orderId ): void
	{
		$order				= $this->checkOrder( (string) $orderId );
		$order->customer	= $this->getCustomerOfOrder( $order );
		$order->positions	= $this->logicShop->getOrderPositions( $order->orderId, TRUE );
		if( !$order->customer && ( $order->userId || $order->customerId ) )
			$this->messenger->noteNotice( $this->getWords( 'msg' )['noticeCustomerRemoved'] );

		$logicBridge	= new Logic_ShopBridge( $this->env );
		$bridges		= [];
		$removed		= [];
		foreach( $order->positions as $position ){
			$bridge	= $logicBridge->getBridge( $position->bridgeId );
			$bridges[$position->bridgeId]	= $bridge->data;
			if( !$bridge->object->check( $position->articleId, FALSE ) )
				$removed[]	= $position->positionId;
		}
		$this->addData( 'order', $order );
		$this->addData( 'bridges', $bridges );
		$this->addData( 'removed', $removed );
		$this->addData( 'nextStatuses', $this->logicShop->getNextOrderStatuses( $order ) );
	}

	/**
	 *	Stores filters in session.
	 *	Links can set some of the filters, only. In this case the order is kept and the other filters are reset.
	 *	@param		string|bool		$reset
	 *	@return		void
	 */
	public function filter( $reset = FALSE ): void
	{
		foreach( ['customer', 'status'] as $key )
			$this->session->remove( $this->filterSessionPrefix.$key );
		if( $reset )
			$this->session->remove( $this->filterSessionPrefix.'order' );
		else{
			$customer	= $this->request->get( 'customer' );
			$status		= $this->request->get( 'status' );
			$order		= $this->request->get( 'order' );
			if( is_string( $customer ) && '' !== trim( $customer ) )
				$this->session->set( $this->filterSessionPrefix.'customer', trim( $customer ) );
			if( is_array( $status ) || $this->request->has( 'filter' ) ){							//  form does not send empty selection
				$status	= array_intersect( array_keys( $this->getWords( 'states' ) ), array_filter( (array) $status, 'is_scalar' ) );
				$this->session->set( $this->filterSessionPrefix.'status', array_map( 'intval', array_values( $status ) ) );
			}
			if( is_string( $order ) && array_key_exists( $order, $this->getWords( 'filter-orders' ) ) )
				$this->session->set( $this->filterSessionPrefix.'order', $order );
		}
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@param		int|string		$pageNr
	 *	@return		void
	 */
	public function index( $pageNr = 0 ): void
	{
		$filters	= $this->getFilters();
		$conditions	= [];
		if( '' !== $filters['customer'] )
			$conditions['orderId']	= $this->logicShop->findOrderIds( $filters['customer'] ) ?: [0];
		if( [] !== $filters['status'] )
			$conditions['status']	= $filters['status'];
		[$column, $direction]	= explode( ':', $filters['order'] );

		$total		= $this->logicShop->countOrders( $conditions );
		$pages		= (int) ceil( $total / self::LIMIT );
		$pageNr		= max( 0, min( $pages - 1, (int) $pageNr ) );

		$orders		= [$column => $direction, 'orderId' => $direction];								//  keep order of entries with same time
		$orders		= $this->logicShop->getOrders( $conditions, $orders, [$pageNr * self::LIMIT, self::LIMIT] );
		foreach( $orders as $order )
			$order->customer	= $this->getCustomerOfOrder( $order );

		$this->addData( 'orders', $orders );
		$this->addData( 'total', $total );
		$this->addData( 'pageNr', $pageNr );
		$this->addData( 'pages', $pages );
		$this->addData( 'filters', $filters );
	}

	/**
	 *	@param		string		$positionId
	 *	@return		void
	 */
	public function setPositionStatus( $positionId ): void
	{
		$this->checkPost();
		$words		= (object) $this->getWords( 'msg' );
		$position	= ctype_digit( (string) $positionId ) ? $this->logicShop->getOrderPosition( $positionId ) : NULL;
		if( !$position ){
			$this->messenger->noteError( $words->errorInvalidPositionId );
			$this->restart( NULL, TRUE );
		}
		$order		= $this->checkOrder( (string) $position->orderId );
		$status		= (int) $this->request->getFromSource( 'status', 'POST' );
		$isValid	= in_array( $status, [Model_Shop_Order_Position::STATUS_ORDERED, Model_Shop_Order_Position::STATUS_DELIVERED], TRUE );
		if( $isValid && $order->status >= Model_Shop_Order::STATUS_AUTHENTICATED && $status > $position->status ){
			$this->logicShop->setOrderPositionStatus( $positionId, $status );
			$this->messenger->noteSuccess( $words->successPositionStatus );
		}
		else
			$this->messenger->noteError( $words->errorInvalidStatus );
		$this->restart( 'edit/'.$order->orderId, TRUE );
	}

	/**
	 *	@param		string		$orderId
	 *	@return		void
	 */
	public function setStatus( $orderId ): void
	{
		$this->checkPost();
		$words	= (object) $this->getWords( 'msg' );
		$order	= $this->checkOrder( (string) $orderId );
		$status	= (string) $this->request->getFromSource( 'status', 'POST' );
		if( in_array( $status, array_map( 'strval', $this->logicShop->getNextOrderStatuses( $order ) ), TRUE ) ){
			$this->logicShop->setOrderStatus( $order->orderId, $status );
			$this->messenger->noteSuccess( $words->successStatus );
		}
		else
			$this->messenger->noteError( $words->errorInvalidStatus );
		$this->restart( 'edit/'.$order->orderId, TRUE );
	}

	/**
	 *	Returns order or redirects to list if order is not existing.
	 *	@param		string		$orderId
	 *	@return		object
	 */
	protected function checkOrder( string $orderId ): object
	{
		try{
			if( ctype_digit( $orderId ) )
				return $this->logicShop->getOrder( $orderId );
		}
		catch( RangeException ){}
		$this->messenger->noteError( $this->getWords( 'msg' )['errorInvalidOrderId'] );
		$this->restart( NULL, TRUE );
	}

	/**
	 *	@return		array{customer: string, status: int[], order: string}
	 */
	protected function getFilters(): array
	{
		$order	= $this->session->get( $this->filterSessionPrefix.'order' );
		if( !is_string( $order ) || !array_key_exists( $order, $this->getWords( 'filter-orders' ) ) )
			$order	= self::DEFAULT_ORDER;
		return [
			'customer'	=> (string) $this->session->get( $this->filterSessionPrefix.'customer' ),
			'status'	=> array_map( 'intval', (array) ( $this->session->get( $this->filterSessionPrefix.'status' ) ?? self::DEFAULT_STATUSES ) ),
			'order'		=> $order,
		];
	}
}
