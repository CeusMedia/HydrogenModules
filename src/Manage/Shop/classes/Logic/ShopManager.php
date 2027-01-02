<?php
/** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\HydrogenFramework\Logic;

class Logic_ShopManager extends Logic
{
	/**	@var	int[]		STATUSES_COUNTING	Order states counting for statistics */
	public const STATUSES_COUNTING	= [
		Model_Shop_Order::STATUS_ORDERED,
		Model_Shop_Order::STATUS_PAYED,
		Model_Shop_Order::STATUS_PARTLY_DELIVERED,
		Model_Shop_Order::STATUS_DELIVERED,
		Model_Shop_Order::STATUS_COMPLETED,
	];

	/**	@var	array<int,int[]>	STATUS_TRANSITIONS	Map of order states and states allowed to follow */
	public const STATUS_TRANSITIONS	= [
		Model_Shop_Order::STATUS_COMPLAINED			=> [
			Model_Shop_Order::STATUS_REFUNDED,
		],
		Model_Shop_Order::STATUS_NOT_DELIVERED		=> [
			Model_Shop_Order::STATUS_REFUNDED,
		],
		Model_Shop_Order::STATUS_NOT_PAYED			=> [
			Model_Shop_Order::STATUS_PAYED,
		],
		Model_Shop_Order::STATUS_ORDERED			=> [
			Model_Shop_Order::STATUS_NOT_PAYED,
			Model_Shop_Order::STATUS_REVERSED,
			Model_Shop_Order::STATUS_PAYED,
		],
		Model_Shop_Order::STATUS_PAYED				=> [
			Model_Shop_Order::STATUS_REFUNDED,
			Model_Shop_Order::STATUS_DELIVERED,
		],
		Model_Shop_Order::STATUS_PARTLY_DELIVERED	=> [
			Model_Shop_Order::STATUS_COMPLAINED,
			Model_Shop_Order::STATUS_DELIVERED,
		],
		Model_Shop_Order::STATUS_DELIVERED			=> [
			Model_Shop_Order::STATUS_COMPLAINED,
			Model_Shop_Order::STATUS_COMPLETED,
		],
		Model_Shop_Order::STATUS_COMPLETED			=> [
			Model_Shop_Order::STATUS_COMPLAINED,
		],
	];

	/**	@var		Model_Address				$modelAddress */
	protected Model_Address $modelAddress;

	/**	@var		Model_Shop_Order			$modelOrder */
	protected Model_Shop_Order $modelOrder;

	/**	@var		Model_User					$modelUser */
	protected Model_User $modelUser;

	/**	@var		Logic_ShopResource			$logicShop */
	protected Logic_ShopResource $logicShop;

	/**
	 *	Returns number of orders for given conditions.
	 *	@access		public
	 *	@param		array		$conditions
	 *	@return		integer
	 */
	public function countOrders( array $conditions ): int
	{
		return $this->logicShop->countOrders( $conditions );
	}

	/**
	 *	Returns IDs of orders by order number or name of customer.
	 *	Names of guest customers are stored in addresses, others in user accounts.
	 *	@access		public
	 *	@param		string		$query		Order number or (parts of) name
	 *	@return		array<int|string>
	 */
	public function findOrderIds( string $query ): array
	{
		$query		= trim( $query );
		if( 1 === preg_match( '/^#?([0-9]{1,10})$/', $query, $matches ) )
			return [(int) $matches[1]];

		$orderIds	= [];
		foreach( ['customer' => 'customerId', 'user' => 'userId'] as $relationType => $column ){
			$ids	= $this->getIdsByName( $this->modelAddress, 'relationId', $query, ['relationType' => $relationType], ['firstname', 'surname', 'institution'] );
			if( 'user' === $relationType )
				$ids	= array_unique( array_merge( $ids, $this->getIdsByName( $this->modelUser, 'userId', $query ) ) );
			if( [] !== $ids )
				$orderIds[]	= $this->modelOrder->getAll( [$column => array_values( $ids )], [], [], ['orderId'] );
		}
		return array_values( array_unique( array_merge( ...$orderIds ) ) );
	}

	/**
	 *	Returns states which can be set on order, next.
	 *	@access		public
	 *	@param		object		$order		Order data object
	 *	@return		int[]
	 */
	public function getNextOrderStatuses( object $order ): array
	{
		return self::STATUS_TRANSITIONS[(int) $order->status] ?? [];
	}

	/**
	 *	@param		object|int|string		$orderObjectOrId
	 *	@return		object
	 *	@throws		RangeException			if order, user or customer is not existing
	 *	@throws		RuntimeException		if order has neither user nor customer assigned
	 */
	public function getOrderCustomer( object|int|string $orderObjectOrId ): object
	{
		return $this->logicShop->getOrderCustomer( $orderObjectOrId );
	}

	/**
	 *	@param		int|string	$orderId
	 *	@param		bool		$extended		Flag: also load [customer,positions,shipping,(options),payment,taxes], default: no
	 *	@return		Entity_Shop_Order
	 *	@throws		RangeException				if given order ID is invalid
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getOrder( int|string $orderId, bool $extended = FALSE ): object
	{
		$order	= $this->logicShop->getOrder( $orderId );
		if( !$extended )
			return $order;
		if( $order->userId || $order->customerId )
			return $this->logicShop->getOrder( $orderId, TRUE );
		$order->positions	= $this->logicShop->getOrderPositions( $orderId, TRUE );				//  aborted cart: no customer, shipping etc.
		return $order;
	}

	public function getOrders( array $conditions = [], array $orders = [], array $limits = [] ): array
	{
		return $this->logicShop->getOrders( $conditions, $orders, $limits );
	}

	/**
	 *	@param		int|string		$orderId
	 *	@param		bool			$extended		Flag: extend by article entities
	 *	@return		array<Entity_Shop_Order_Position>
	 */
	public function getOrderPositions( int|string $orderId, bool $extended = FALSE ): array
	{
		return $this->logicShop->getOrderPositions( $orderId, $extended );
	}

	/**
	 *	@param		int|string		$positionId
	 *	@param		bool			$extended		Flag: extend by article entity
	 *	@return		Entity_Shop_Order_Position|NULL
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getOrderPosition( int|string $positionId, bool $extended = FALSE ): ?object
	{
		return $this->logicShop->getOrderPosition( $positionId, $extended );
	}

	/**
	 *	Returns number and sums of orders for each status.
	 *	@access		public
	 *	@return		array<int,object{count: int, price: float, priceTaxed: float}>
	 */
	public function getOrderSumsByStatus(): array
	{
		$sums	= [];
		$query	= 'SELECT status, COUNT(*) AS number, SUM(price) AS price, SUM(priceTaxed) AS priceTaxed FROM '.$this->getOrderTable().' GROUP BY status';
		foreach( $this->env->getDatabase()->query( $query )->fetchAll( PDO::FETCH_OBJ ) as $row )
			$sums[(int) $row->status]	= (object) [
				'count'			=> (int) $row->number,
				'price'			=> (float) $row->price,
				'priceTaxed'	=> (float) $row->priceTaxed,
			];
		return $sums;
	}

	/**
	 *	Returns number of orders and turnover for each year since first order, including years without orders.
	 *	@access		public
	 *	@return		array<int,object{year: int, orders: int, unpriced: int, turnover: float, turnoverTaxed: float}>
	 */
	public function getOrderSumsByYear(): array
	{
		$years	= [];
		$query	= '
SELECT
	YEAR(FROM_UNIXTIME(createdAt)) AS orderYear,
	COUNT(*) AS orders,
	SUM(price = 0) AS unpriced,
	SUM(price) AS turnover,
	SUM(priceTaxed) AS turnoverTaxed
FROM '.$this->getOrderTable().'
WHERE
	createdAt > 0 AND
	status IN ('.join( ', ', self::STATUSES_COUNTING ).')
GROUP BY orderYear
ORDER BY orderYear ASC';
		foreach( $this->env->getDatabase()->query( $query )->fetchAll( PDO::FETCH_OBJ ) as $row )
			$years[(int) $row->orderYear]	= (object) [
				'year'			=> (int) $row->orderYear,
				'orders'		=> (int) $row->orders,
				'unpriced'		=> (int) $row->unpriced,
				'turnover'		=> (float) $row->turnover,
				'turnoverTaxed'	=> (float) $row->turnoverTaxed,
			];
		if( [] === $years )
			return [];
		foreach( range( min( array_keys( $years ) ), max( array_keys( $years ) ) ) as $year )
			$years[$year]	??= (object) ['year' => $year, 'orders' => 0, 'unpriced' => 0, 'turnover' => .0, 'turnoverTaxed' => .0];
		ksort( $years );
		return $years;
	}

	/**
	 *	Change order position status.
	 *	@access		public
	 *	@param		integer|string		$positionId		Order position ID
	 *	@param		integer|string		$status			Status to set
	 *	@return		integer				1: order changed, 0: nothing changed
	 */
	public function setOrderPositionStatus( int|string $positionId, int|string $status ): int
	{
		return (int) $this->logicShop->setOrderPositionStatus( $positionId, (int) $status );
	}

	/**
	 *	Change order status.
	 *	Attention: Does not change stock quantity of articles, other than Logic_ShopResource::setOrderStatus.
	 *	@access		public
	 *	@param		integer|string	$orderId		Order ID
	 *	@param		integer|string	$status			Status to set
	 *	@return		integer			1: order changed, 0: nothing changed
	 */
	public function setOrderStatus( int|string $orderId, int|string $status ): int
	{
		return $this->modelOrder->edit( $orderId, [
			'status'		=> (int) $status,
			'modifiedAt'	=> time(),
		] );
	}

	protected function __onInit(): void
	{
		$this->logicShop	= new Logic_ShopResource( $this->env );
		$this->modelAddress	= new Model_Address( $this->env );
		$this->modelOrder	= new Model_Shop_Order( $this->env );
		$this->modelUser	= new Model_User( $this->env );
	}

	/**
	 *	Finds IDs of entries where each word of given name is part of one of the given columns.
	 *	@param		object		$model
	 *	@param		string		$idColumn
	 *	@param		string		$name
	 *	@param		array		$conditions		Additional conditions
	 *	@param		string[]	$columns		Columns to search in
	 *	@return		array<int|string>
	 */
	protected function getIdsByName( object $model, string $idColumn, string $name, array $conditions = [], array $columns = ['firstname', 'surname'] ): array
	{
		$ids	= NULL;
		foreach( preg_split( '/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY ) as $word ){
			$found	= [];
			foreach( $columns as $column )
				$found	= array_merge( $found, $model->getAll( $conditions + [$column => '%'.$word.'%'], [], [], [$idColumn] ) );
			$ids	= NULL === $ids ? $found : array_intersect( $ids, $found );
		}
		return array_values( array_unique( $ids ?? [] ) );
	}

	protected function getOrderTable(): string
	{
		return $this->env->getDatabase()->getPrefix().'shop_orders';
	}
}
