<?php

use CeusMedia\Bootstrap\Nav\PageControl;
use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\View;
use View_Manage_Shop as V;

/** @var WebEnvironment $env */
/** @var View $view */
/** @var array<string,array<string|string>> $words */
/** @var object[] $orders */
/** @var int $pageNr */
/** @var int $pages */
/** @var int $total */

$w			= (object) $words['index'];

$colorMap	= [
	Model_Shop_Order::STATUS_COMPLETED			=> 'success',
	Model_Shop_Order::STATUS_COMPLAINED			=> 'warning',
	Model_Shop_Order::STATUS_ORDERED			=> 'warning',
	Model_Shop_Order::STATUS_PAYED				=> 'warning',
	Model_Shop_Order::STATUS_PARTLY_DELIVERED	=> 'warning',
	Model_Shop_Order::STATUS_DELIVERED			=> 'warning',
	Model_Shop_Order::STATUS_REFUNDED			=> 'error',
	Model_Shop_Order::STATUS_NOT_DELIVERED		=> 'error',
	Model_Shop_Order::STATUS_NOT_PAYED			=> 'error',
	Model_Shop_Order::STATUS_REVERSED			=> 'error',
	Model_Shop_Order::STATUS_CANCELLED			=> 'error'
];

$table	= HtmlTag::create( 'div', '<em>'.$w->noEntries.'</em>', ['class' => 'alert alert-info'] );
if( $orders ){
	$rows	= [];
	foreach( $orders as $order ){
		$link	= HtmlTag::create( 'a', V::escape( V::getCustomerName( $order->customer ) ?: '-' ), ['href' => './manage/shop/order/edit/'.$order->orderId] );
		$rows[]	= HtmlTag::create( 'tr', [
			HtmlTag::create( 'td', '<small class="muted">#'.$order->orderId.'</small>' ),
			HtmlTag::create( 'td', $link, ['class' => 'autocut'] ),
			HtmlTag::create( 'td', V::formatPrice( $order->priceTaxed ), ['class' => 'cell-order-price'] ),
			HtmlTag::create( 'td', '<small>'.( $words['states'][$order->status] ?? $order->status ).'</small>' ),
			HtmlTag::create( 'td', '<small>'.( $order->createdAt ? date( 'd.m.Y', $order->createdAt ) : '-' ).'</small>' ),
			HtmlTag::create( 'td', '<small>'.( $order->modifiedAt ? date( 'd.m.Y', $order->modifiedAt ) : '-' ).'</small>' ),
		], ['class' => $colorMap[$order->status] ?? 'info'] );
	}
	$colgroup	= HtmlElements::ColumnGroup( '9%', '', '14%', '22%', '13%', '13%' );
	$thead		= HtmlTag::create( 'thead', HtmlTag::create( 'tr', [
		HtmlTag::create( 'th', $w->columnId ),
		HtmlTag::create( 'th', $w->columnCustomer ),
		HtmlTag::create( 'th', $w->columnPrice, ['class' => 'cell-order-price'] ),
		HtmlTag::create( 'th', $w->columnStatus ),
		HtmlTag::create( 'th', $w->columnCreated ),
		HtmlTag::create( 'th', $w->columnModified ),
	] ) );
	$tbody		= HtmlTag::create( 'tbody', $rows );
	$table		= HtmlTag::create( 'table', $colgroup.$thead.$tbody, ['class' => 'table table-condensed table-hover table-striped table-fixed'] );
}

$pagination	= $pages > 1 ? ( new PageControl( './manage/shop/order/index', $pageNr, $pages ) )->render() : '';
$footer		= $pagination ? '<div class="buttonbar shop-list-footer">'.$pagination.'</div>' : '';

return V::renderTabs( $env, 'order' ).'
<div class="row-fluid">
	<div class="span3">
		'.$view->loadTemplateFile( 'manage/shop/order/filter.php' ).'
	</div>
	<div class="span9">
		<div class="content-panel content-panel-table">
			<h3>'.$w->heading.' <small>('.number_format( $total, 0, ',', '.' ).')</small></h3>
			<div class="content-panel-inner">
				<div class="shop-list">'.$table.'</div>
				'.$footer.'
			</div>
		</div>
	</div>
</div>';
