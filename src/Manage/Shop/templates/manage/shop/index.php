<?php

use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use View_Manage_Shop as V;

/** @var WebEnvironment $env */
/** @var array<string,array<string,string>> $words */
/** @var array<int,object{count: int, price: float, priceTaxed: float}> $sums */
/** @var array<object> $latest */

$w		= (object) $words['index'];

$sum	= static function( string $key, array $statuses ) use ( $sums ): int|float{
	return array_sum( array_map( static fn( int $status ) => $sums[$status]->$key ?? 0, $statuses ) );
};
$format		= static fn( int|float $number, int $decimals = 0 ): string => number_format( $number, $decimals, ',', '.' );
$linkOrders	= static function( string $label, array $statuses ) use ( $sum, $format ): string{
	$query	= http_build_query( ['status' => $statuses] );
	$label	= sprintf( $label, $format( $sum( 'count', $statuses ) ) );
	return HtmlTag::create( 'li', HtmlTag::create( 'a', $label, ['href' => './manage/shop/order/filter?'.$query] ) );
};

$counting	= Logic_ShopManager::STATUSES_COUNTING;
$open		= array_values( array_diff( $counting, [Model_Shop_Order::STATUS_COMPLETED] ) );

$listLatest	= '<p><em class="muted">'.$w->noOrders.'</em></p>';
if( $latest ){
	$listLatest	= [];
	foreach( $latest as $order ){
		$label	= V::escape( '#'.$order->orderId.' '.( V::getCustomerName( $order->customer ) ?: '-' ) );
		$facts	= date( 'd.m.Y', $order->createdAt ).' &middot; '.V::formatPrice( $order->priceTaxed );
		$listLatest[]	= '<li><a href="./manage/shop/order/edit/'.$order->orderId.'">'.$label.'<br/><small class="muted">'.$facts.'</small></a></li>';
	}
	$listLatest	= '<ul class="nav nav-pills nav-stacked">'.join( $listLatest ).'</ul>';
}

return V::renderTabs( $env ).'
<div class="row-fluid">
	<div class="span4">
		<div class="content-panel">
			<h3>'.$w->headingOpen.'</h3>
			<div class="content-panel-inner">
				<ul class="nav nav-pills nav-stacked">
					'.$linkOrders( $w->linkNotPayed, [Model_Shop_Order::STATUS_ORDERED] ).'
					'.$linkOrders( $w->linkNotDelivered, [Model_Shop_Order::STATUS_PAYED, Model_Shop_Order::STATUS_PARTLY_DELIVERED] ).'
					'.$linkOrders( $w->linkNotFinished, $open ).'
				</ul>
			</div>
		</div>
	</div>
	<div class="span4">
		<div class="content-panel">
			<h3>'.$w->headingTotal.'</h3>
			<div class="content-panel-inner">
				<ul class="nav nav-pills nav-stacked">
					'.$linkOrders( $w->linkOrders, $counting ).'
				</ul>
				<dl class="dl-horizontal shop-facts">
					<dt>'.$w->labelNet.'</dt><dd>'.V::formatPrice( $sum( 'price', $counting ) ).'</dd>
					<dt>'.$w->labelGross.'</dt><dd>'.V::formatPrice( $sum( 'priceTaxed', $counting ) ).'</dd>
				</dl>
			</div>
		</div>
	</div>
	<div class="span4">
		<div class="content-panel">
			<h3>'.$w->headingLatest.'</h3>
			<div class="content-panel-inner">
				'.$listLatest.'
			</div>
		</div>
	</div>
</div>';
