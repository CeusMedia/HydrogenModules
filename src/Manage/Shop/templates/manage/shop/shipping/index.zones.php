<?php
use CeusMedia\Bootstrap\Modal\Dialog as BootstrapModalDialog;
use CeusMedia\Bootstrap\Modal\Trigger as BootstrapModalTrigger;
use CeusMedia\Common\UI\HTML\Tag as Html;
use View_Manage_Shop as V;

/** @var object $zones */
/** @var object $grades */
/** @var string[] $zoneCountries */
/** @var array<string,string> $countryMap */
/** @var array<string,array<string,string>> $words */
/** @var string $token */

$w	= (object) $words['zones'];

$iconRemove	= Html::create( 'i', '', ['class' => 'fa fa-fw fa-remove'] );

$hasFallback	= [] !== array_filter( $zones, static fn( object $zone ): bool => (bool) $zone->fallback );

$heads	= [];
$cols	= [];
foreach( $grades as $grade ){
	$input	= Html::create( 'input', NULL, [
		'type'	=> 'number',
		'step'	=> '0.01',
		'min'	=> 0,
		'name'	=> 'price['.$grade->gradeId.']',
		'id'	=> 'input_zone_price_'.$grade->gradeId,
		'class'	=> 'span12',
		'value'	=> number_format( 0, 2 ),
	] );
	$heads[]	= Html::create( 'th', V::escape( $grade->title ), ['class' => 'cell-price'] );
	$cols[]		= Html::create( 'td', $input, ['class' => 'cell-price'] );
}
$thead		= Html::create( 'thead', Html::create( 'tr', $heads ) );
$tbody		= Html::create( 'tbody', Html::create( 'tr', $cols ) );
$listGrades	= Html::create( 'table', [$thead, $tbody], ['class' => 'table table-condensed table-striped'] );

$listCountries	= [];
foreach( $countryMap as $countryCode => $countryLabel ){
	if( in_array( $countryCode, $zoneCountries ) )
		continue;
	$input	= Html::create( 'input', NULL, [
		'type'	=> 'checkbox',
		'name'	=> 'country[]',
		'id'	=> 'input_country_'.$countryCode,
		'value'	=> $countryCode,
	] );
	$label	= Html::create( 'label', $input.'&nbsp;'.$countryLabel, ['class' => 'checkbox'] );
	$listCountries[]	= Html::create( 'li', $label );
}
$listCountries	= Html::create( 'ul', $listCountries, ['class' => 'unstyled'] );
$modalBody	= Html::create( 'div', array(
	Html::create( 'input', NULL, ['type' => 'hidden', 'name' => 'token', 'value' => $token] ),
	Html::create( 'div', array(
		Html::create( 'div', array(
			Html::create( 'label', $w->labelTitle, ['class' => 'mandatory required', 'for' => 'input_zone_title'] ),
			Html::create( 'input', NULL, [
				'type'		=> 'text',
				'name'		=> 'title',
				'id'		=> 'input_zone_title',
				'class'		=> 'span12',
				'required'	=> 'required',
				'maxlength'	=> 100,
			] ),
		), ['class' => 'span12'] ),
	), ['class' => 'row-fluid'] ),
	Html::create( 'div', array(
		Html::create( 'div', array(
			Html::create( 'label', $w->labelCountries ),
			Html::create( 'div', Html::create( 'label', join( array(
				Html::create( 'input', NULL, array(
					'type'		=> 'checkbox',
					'name'		=> 'fallback',
					'id'		=> 'input_zone_fallback',
					'value'		=> '1',
					'oninput'	=> 'ModuleManageShopShipping.toggleModalCountries()',
					'disabled'	=> $hasFallback ? 'disabled' : NULL,
				) ),
				'&nbsp;'.( $hasFallback ? '<span class="muted">'.$w->labelFallback.'</span>' : $w->labelFallback )
			) ), ['class' => 'checkbox'] ) ),
			Html::create( 'div', $listCountries, array(
				'id'	=> 'modal-countries',
				'class'	=> '',
				'style'	=> 'max-height: 120px; overflow: hidden; overflow-y: auto; padding: 0.5em; border: 1px solid rgba(127, 127, 127, 0.45); border-radius: 0.3em 0em 0em 0.3em',
			) ),
		), ['class' => 'span12'] ),
	), ['class' => 'row-fluid'] ),
	Html::create( 'div', array(
		Html::create( 'div', array(
			Html::create( 'label', $w->labelPrices ),
			$listGrades
		), ['class' => 'span12'] ),
	), ['class' => 'row-fluid'] ),
) );
$modalZone	= new BootstrapModalDialog( 'modalAddZone' );
$modalZone->setBody( $modalBody )->setHeading( $w->modalHeading );
$modalZone->setFormAction( './manage/shop/shipping/addZone' );
$modalZone->setSubmitButtonClass( 'btn btn-primary' );
$modalZone->setSubmitButtonLabel( $w->buttonSave );
$modalZone->setSubmitButtonIconClass( 'fa fa-fw fa-check' );
$modalZone->setCloseButtonClass( 'btn' );
$modalZone->setCloseButtonLabel( $w->buttonCancel );
$modalZone->setCloseButtonIconClass( 'fa fa-fw fa-arrow-left' );

$modalZoneTrigger	= new BootstrapModalTrigger( 'modalAddZone' );
$modalZoneTrigger->setLabel( $w->buttonAdd )->setIcon( 'fa fa-fw fa-plus' );
$modalZoneTrigger->setAttributes( ['class' => 'btn btn-success'] );
$rows	= [];
foreach( $zones as $zone ){
	$buttonRemove	= Html::create( 'button', $iconRemove, [
		'type'			=> 'submit',
		'formaction'	=> './manage/shop/shipping/removeZone/'.$zone->zoneId,
		'class'			=> 'btn btn-inverse btn-mini',
		'title'			=> $w->buttonRemove,
		'onclick'		=> 'return confirm('.json_encode( $w->confirmRemove ).');',
	] );
	if( $zone->fallback )
		$countries	= '*';
	else{
		$countries		= [];
		foreach( $zone->countries as $countryCode )
			$countries[]	= Html::create( 'abbr', $countryCode, ['title' => $countryMap[$countryCode] ?? NULL] );
		$countries	= join( ', ', $countries );
	}
	$rows[]	= Html::create( 'tr', array(
		Html::create( 'td', V::escape( $zone->title ) ),
		Html::create( 'td', $countries ),
		Html::create( 'td', $buttonRemove, ['style' => 'text-align: right'] ),
	) );
}
$thead	= Html::create( 'tr', [Html::create( 'th', $w->headTitle ), Html::create( 'th', $w->headCountries ), Html::create( 'th', '' )] );
$thead	= Html::create( 'thead', $thead );
$tbody	= Html::create( 'tbody', $rows );
$table	= Html::create( 'table', [$thead, $tbody], ['class' => 'table'] );
$panelZones	= Html::create( 'div', array(
	Html::create( 'h3', $w->heading ),
	Html::create( 'div', array(
		Html::create( 'form', [
			Html::create( 'input', NULL, ['type' => 'hidden', 'name' => 'token', 'value' => $token] ),
			$table,
		], ['action' => './manage/shop/shipping', 'method' => 'POST'] ),
		Html::create( 'div', $modalZoneTrigger, ['class' => 'buttonbar'] ),
	), ['class' => 'content-panel-inner'] ),
), ['class' => 'content-panel'] );

return $panelZones.$modalZone->render();
