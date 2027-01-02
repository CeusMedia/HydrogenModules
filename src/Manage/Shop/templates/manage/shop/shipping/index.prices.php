<?php
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use View_Manage_Shop as V;

/** @var object $zones */
/** @var object $grades */
/** @var array<int|string,array<int|string,float|int|string>> $priceMatrix */
/** @var array<string,array<string,string>> $words */
/** @var string $token */

$w	= (object) $words['prices'];

$iconSave	= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-check'] );

/*  --  PANEL: PRICES  --  */
$panelPrices	= '';
if( $zones && $grades ){
	$rows	= [];
	$thead	= [HtmlTag::create( 'th', $w->headZonesGrades )];
	foreach( $grades as $grade )
		$thead[]	= HtmlTag::create( 'th', V::escape( $grade->title ), ['class' => 'cell-price'] );
	$thead	= HtmlTag::create( 'thead', HtmlTag::create( 'tr', $thead ) );
	foreach( $zones as $zone ){
		$row	= [HtmlTag::create( 'th', V::escape( $zone->title ) )];
		foreach( $grades as $grade ){
			$price	= number_format( (float) ( $priceMatrix[$zone->zoneId][$grade->gradeId] ?? 0 ), 2, '.', '' );
			$input	= HtmlTag::create( 'input', NULL, [
				'type'	=> 'number',
				'step'	=> '0.01',
				'min'	=> '0',
				'name'	=> 'price['.$zone->zoneId.']['.$grade->gradeId.']',
				'id'	=> 'input_price_'.$zone->zoneId.'_'.$grade->gradeId,
				'class'	=> 'span6',
				'value'	=> $price,
				'style'	=> 'text-align: right;',
			] );
			$row[]	= HtmlTag::create( 'td', $input, ['class' => 'cell-price'] );
		}
		$rows[]	= HtmlTag::create( 'tr', $row );
	}
	$tbody	= HtmlTag::create( 'tbody', $rows );
	$table	= HtmlTag::create( 'table', [$thead, $tbody], ['class' => 'table'] );
	$panelPrices	= HtmlTag::create( 'div', array(
		HtmlTag::create( 'h3', $w->heading ),
		HtmlTag::create( 'div', array(
			HtmlTag::create( 'form', array(
				HtmlTag::create( 'input', NULL, ['type' => 'hidden', 'name' => 'token', 'value' => $token] ),
				$table,
				HtmlTag::create( 'div', array(
					HtmlTag::create( 'button', $iconSave.'&nbsp;'.$w->buttonSave, [
						'type'	=> 'submit',
						'name'	=> 'save',
						'class'	=> 'btn btn-primary',
					] ),
				), ['class' => 'buttonbar'] ),
			), [
				'action'	=> './manage/shop/shipping/setPrices',
				'method'	=> 'POST',
			] ),
		), ['class' => 'content-panel-inner'] ),
	), ['class' => 'content-panel'] );
}

return $panelPrices;
