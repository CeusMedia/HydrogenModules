<?php

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use View_Manage_Shop as V;

/** @var WebEnvironment $env */
/** @var array<string,array<string|string>> $words */
/** @var object $order */
/** @var array<int|string,object> $bridges */
/** @var array<int|string> $removed */
/** @var int[] $nextStatuses */
/** @var string $token */

$w				= (object) $words['edit'];
$wStates		= (object) $words['edit-states'];
$wPositions		= (object) $words['positions'];
$labelsCustomer	= $env->getLanguage()->getWords( 'manage/shop' )['customer'];
$inputToken		= HtmlTag::create( 'input', NULL, ['type' => 'hidden', 'name' => 'token', 'value' => $token] );

/*  --  PANEL: ORDER  --  */
$statusButtons	= [
	Model_Shop_Order::STATUS_PAYED			=> [$wStates->payed, 'btn-warning', 'arrow-right'],
	Model_Shop_Order::STATUS_DELIVERED		=> [$wStates->delivered, 'btn-warning', 'arrow-right'],
	Model_Shop_Order::STATUS_COMPLETED		=> [$wStates->completed, 'btn-success', 'ok'],
	Model_Shop_Order::STATUS_COMPLAINED		=> [$wStates->complained, 'btn-warning', 'arrow-left'],
	Model_Shop_Order::STATUS_NOT_PAYED		=> [$wStates->notPayed, 'btn-danger', 'remove'],
	Model_Shop_Order::STATUS_REVERSED		=> [$wStates->cancelled, 'btn-danger', 'remove'],
	Model_Shop_Order::STATUS_REFUNDED		=> [$wStates->refunded, 'btn-danger', 'remove'],
];
$buttons	= [];
foreach( $statusButtons as $status => [$label, $class, $icon] ){
	if( !in_array( $status, $nextStatuses, TRUE ) )
		continue;
	$isFinal	= in_array( $status, [Model_Shop_Order::STATUS_REVERSED, Model_Shop_Order::STATUS_REFUNDED], TRUE );
	$buttons[]	= HtmlTag::create( 'button', '<i class="icon-'.$icon.' icon-white"></i> '.$label, [
		'type'		=> 'submit',
		'name'		=> 'status',
		'value'		=> (string) $status,
		'class'		=> 'btn btn-small '.$class,
		'onclick'	=> $isFinal ? 'return confirm('.json_encode( $w->confirmFinal ).');' : NULL,
	] );
}
$buttons[]	= HtmlTag::create( 'a', '<i class="icon-question-sign icon-white"></i>', [
	'class'		=> 'btn btn-info btn-small fancybox-auto',
	'href'		=> $env->getConfig()->get( 'path.images' ).'states.png',
	'target'	=> '_blank',
	'title'		=> $w->titleStates,
] );

$facts	= [
	$w->labelOrderId	=> $order->orderId,
	$w->labelCustomerId	=> $order->userId ?: ( $order->customerId ?: '-' ),
	$w->labelDate		=> date( 'd.m.Y', $order->createdAt ).' <small><em>'.date( 'H:i:s', $order->createdAt ).'</em></small>',
	$w->labelPayment	=> V::escape( $order->paymentMethod ?: '-' ),
	$w->labelNet		=> V::formatPrice( $order->price ),
	$w->labelGross		=> V::formatPrice( $order->priceTaxed ),
	$w->labelStatus		=> $words['states'][$order->status] ?? $order->status,
];
$listFacts	= [];
foreach( $facts as $label => $value )
	$listFacts[]	= '<dt>'.$label.'</dt><dd>'.$value.'</dd>';

$panels	= ['
	<div class="span4">
		<div class="content-panel">
			<h4>'.$w->heading.'</h4>
			<div class="content-panel-inner">
				<dl class="dl-horizontal shop-facts">'.join( $listFacts ).'</dl>
				<form action="./manage/shop/order/setStatus/'.$order->orderId.'" method="post" class="shop-status">
					'.$inputToken.'
					'.join( ' ', $buttons ).'
				</form>
			</div>
		</div>
	</div>'];

/*  --  PANELS: ADDRESSES  --  */
$addresses	= [
	$w->headingDelivery	=> $order->customer->addressDelivery ?? NULL,
	$w->headingBilling	=> $order->customer->addressBilling ?? NULL,
];
foreach( array_filter( $addresses ) as $heading => $address ){
	$list	= [];
	foreach( ['institution', 'firstname', 'surname', 'country', 'region', 'city', 'postcode', 'street', 'email', 'phone'] as $key )
		if( '' !== trim( (string) ( $address->$key ?? '' ) ) )
			$list[]	= '<dt>'.$labelsCustomer[$key].'</dt><dd>'.V::escape( $address->$key ).'</dd>';
	$panels[]	= '
	<div class="span4">
		<div class="content-panel">
			<h4>'.$heading.'</h4>
			<div class="content-panel-inner">
				<dl class="dl-horizontal shop-facts">'.join( $list ).'</dl>
			</div>
		</div>
	</div>';
}

/*  --  PANEL: POSITIONS  --  */
$tablePositions	= '<p><em class="muted">'.$wPositions->noEntries.'</em></p>';
if( $order->positions ){
	$isOrdered	= $order->status >= Model_Shop_Order::STATUS_AUTHENTICATED;
	$rows		= [];
	foreach( $order->positions as $position ){
		$bridge	= $bridges[$position->bridgeId];
		$title	= V::escape( $position->article->title );
		if( in_array( $position->positionId, $removed ) )
			$title	.= ' <span class="label">'.$wPositions->labelRemoved.'</span>';
		else if( $bridge->backendUriPath ){
			$url	= str_contains( $bridge->backendUriPath, '%s' )
				? sprintf( $bridge->backendUriPath, (string) $position->articleId )
				: $bridge->backendUriPath.'edit/'.$position->articleId;
			$title	= HtmlTag::create( 'a', $title, ['href' => './'.$url] );
		}
		$buttons	= [];
		foreach( [
			Model_Shop_Order_Position::STATUS_ORDERED	=> [$wPositions->buttonOrdered, 'btn-warning', 'arrow-right'],
			Model_Shop_Order_Position::STATUS_DELIVERED	=> [$wPositions->buttonDelivered, 'btn-success', 'ok'],
		] as $status => [$label, $class, $icon] )
			$buttons[]	= HtmlTag::create( 'button', '<i class="icon-'.$icon.' icon-white"></i> '.$label, [
				'type'			=> 'submit',
				'name'			=> 'status',
				'value'			=> (string) $status,
				'formaction'	=> './manage/shop/order/setPositionStatus/'.$position->positionId,
				'class'			=> 'btn btn-small '.$class,
				'disabled'		=> !$isOrdered || $position->status >= $status ? 'disabled' : NULL,
			] );
		$rows[]		= HtmlTag::create( 'tr', [
			HtmlTag::create( 'td', $position->quantity, ['class' => 'cell-position-quantity'] ),
			HtmlTag::create( 'td', $title ),
			HtmlTag::create( 'td', $position->priceTaxed > 0 ? V::formatPrice( $position->priceTaxed ) : '-', ['class' => 'cell-order-price'] ),
			HtmlTag::create( 'td', '<small>'.V::escape( $bridge->title ).'</small>' ),
			HtmlTag::create( 'td', HtmlTag::create( 'div', $buttons, ['class' => 'btn-group'] ) ),
		], ['class' => [
			Model_Shop_Order_Position::STATUS_ORDERED	=> 'warning',
			Model_Shop_Order_Position::STATUS_DELIVERED	=> 'success',
		][$position->status] ?? 'error'] );
	}
	$colgroup	= HtmlElements::ColumnGroup( '60', '', '110', '180', '210' );
	$thead		= HtmlTag::create( 'thead', HtmlTag::create( 'tr', [
		HtmlTag::create( 'th', $wPositions->headQuantity, ['class' => 'cell-position-quantity'] ),
		HtmlTag::create( 'th', $wPositions->headArticle ),
		HtmlTag::create( 'th', $wPositions->headPrice, ['class' => 'cell-order-price'] ),
		HtmlTag::create( 'th', $wPositions->headBridge ),
		HtmlTag::create( 'th', $wPositions->headStatus ),
	] ) );
	$table		= HtmlTag::create( 'table', $colgroup.$thead.HtmlTag::create( 'tbody', $rows ), ['class' => 'table table-condensed table-hover table-striped'] );
	$tablePositions	= '<form action="./manage/shop/order/edit/'.$order->orderId.'" method="post">'.$inputToken.$table.'</form>';
}

return V::renderTabs( $env, 'order' ).'
<h3><span class="muted">'.$w->heading.'</span> #'.$order->orderId.'</h3>
<div class="row-fluid">
	'.join( $panels ).'
</div>
<div class="content-panel">
	<h4>'.$w->headingArticles.'</h4>
	<div class="content-panel-inner">
		<div class="shop-list">'.$tablePositions.'</div>
		<div class="buttonbar">
			<a href="./manage/shop/order" class="btn btn-small"><i class="icon-arrow-left"></i> '.$w->linkBack.'</a>
		</div>
	</div>
</div>';
