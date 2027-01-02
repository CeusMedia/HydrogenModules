<?php
use CeusMedia\Bootstrap\Modal\Dialog as BootstrapModalDialog;
use CeusMedia\Bootstrap\Modal\Trigger as BootstrapModalTrigger;
use CeusMedia\Common\UI\HTML\Tag as Html;
use View_Manage_Shop as V;

/** @var object $zones */
/** @var object $grades */
/** @var array<string,array<string,string>> $words */
/** @var string $token */

$w	= (object) $words['grades'];

$iconRemove	= Html::create( 'i', '', ['class' => 'fa fa-fw fa-remove'] );

$hasFallback	= [] !== array_filter( $grades, static fn( object $grade ): bool => (bool) $grade->fallback );

$heads	= [];
$cols	= [];
foreach( $zones as $zone ){
	$input	= Html::create( 'input', NULL, [
		'type'	=> 'number',
		'step'	=> '0.01',
		'min'	=> 0,
		'name'	=> 'price['.$zone->zoneId.']',
		'id'	=> 'input_grade_price_'.$zone->zoneId,
		'class'	=> 'span10',
		'value'	=> number_format( 0, 2 ),
	] );
	$heads[]	= Html::create( 'th', V::escape( $zone->title ), ['class' => 'cell-price'] );
	$cols[]		= Html::create( 'td', $input, ['class' => 'cell-price'] );
}
$thead		= Html::create( 'thead', Html::create( 'tr', $heads ) );
$tbody		= Html::create( 'tbody', Html::create( 'tr', $cols ) );
$listZones	= Html::create( 'table', [$thead, $tbody], ['class' => 'table table-condensed table-striped'] );

$modalBody	= Html::create( 'div', array(
	Html::create( 'input', NULL, ['type' => 'hidden', 'name' => 'token', 'value' => $token] ),
	Html::create( 'div', array(
		Html::create( 'div', array(
			Html::create( 'label', $w->labelTitle, ['class' => 'mandatory required', 'for' => 'input_grade_title'] ),
			Html::create( 'input', NULL, [
				'type'		=> 'text',
				'name'		=> 'title',
				'id'		=> 'input_grade_title',
				'class'		=> 'span12',
				'required'	=> 'required',
				'maxlength'	=> 100,
			] ),
		), ['class' => 'span12'] ),
	), ['class' => 'row-fluid'] ),
	Html::create( 'div', array(
		Html::create( 'div', array(
			Html::create( 'label', $w->labelWeight, ['for' => 'input_grade_weight'] ),
			Html::create( 'div', array(
				Html::create( 'div', array(
					Html::create( 'input', NULL, [
						'type'	=> 'number',
						'min'	=> 1,
						'name'	=> 'weight',
						'id'	=> 'input_grade_weight',
						'class'	=> 'span12',
					] ),
				), ['class' => 'span6'] ),
				Html::create( 'div', array(
					Html::create( 'label', join( array(
						Html::create( 'input', NULL, array(
							'type'		=> 'checkbox',
							'name'		=> 'fallback',
							'id'		=> 'input_grade_fallback',
							'value'		=> 1,
							'oninput'	=> 'ModuleManageShopShipping.toggleModalWeight()',
							'disabled'	=> $hasFallback ? 'disabled' : NULL,
						) ),
						'&nbsp;'.( $hasFallback ? '<span class="muted">'.$w->labelFallback.'</span>' : $w->labelFallback )
					) ), ['class' => 'checkbox'] ),
				), ['class' => 'span6'] ),
			) ),
		), ['class' => 'span12'] ),
	), ['class' => 'row-fluid'] ),
	Html::create( 'div', array(
		Html::create( 'div', array(
			Html::create( 'label', $w->labelPrices ),
			$listZones
		), ['class' => 'span12'] ),
	), ['class' => 'row-fluid'] ),
) );
$modalGrade	= new BootstrapModalDialog( 'modalAddGrade' );
$modalGrade->setBody( $modalBody )->setHeading( $w->modalHeading );
$modalGrade->setFormAction( './manage/shop/shipping/addGrade' );
$modalGrade->setSubmitButtonClass( 'btn btn-primary' );
$modalGrade->setSubmitButtonLabel( $w->buttonSave );
$modalGrade->setSubmitButtonIconClass( 'fa fa-fw fa-check' );
$modalGrade->setCloseButtonClass( 'btn' );
$modalGrade->setCloseButtonLabel( $w->buttonCancel );
$modalGrade->setCloseButtonIconClass( 'fa fa-fw fa-arrow-left' );

$modalGradeTrigger	= new BootstrapModalTrigger( 'modalAddGrade' );
$modalGradeTrigger->setLabel( $w->buttonAdd )->setIcon( 'fa fa-fw fa-plus' );
$modalGradeTrigger->setAttributes( ['class' => 'btn btn-success'] );

$rows	= [];
foreach( $grades as $grade ){
	$buttonRemove	= Html::create( 'button', $iconRemove, [
		'type'			=> 'submit',
		'formaction'	=> './manage/shop/shipping/removeGrade/'.$grade->gradeId,
		'class'			=> 'btn btn-inverse btn-mini',
		'title'			=> $w->buttonRemove,
		'onclick'		=> 'return confirm('.json_encode( $w->confirmRemove ).');',
	] );
	$weight			= $grade->weight.' g';
	if( $grade->fallback )
		$weight	= '*';
	$rows[]	= Html::create( 'tr', array(
		Html::create( 'td', V::escape( $grade->title ) ),
		Html::create( 'td', $weight ),
		Html::create( 'td', $buttonRemove, ['style' => 'text-align: right'] ),
	) );
}
$thead	= Html::create( 'tr', [Html::create( 'th', $w->headTitle ), Html::create( 'th', $w->headWeight ), Html::create( 'th', '' )] );
$thead	= Html::create( 'thead', $thead );
$tbody	= Html::create( 'tbody', $rows );
$table	= Html::create( 'table', [$thead, $tbody], ['class' => 'table'] );
$panelGrades	= Html::create( 'div', array(
	Html::create( 'h3', $w->heading ),
	Html::create( 'div', array(
		Html::create( 'form', [
			Html::create( 'input', NULL, ['type' => 'hidden', 'name' => 'token', 'value' => $token] ),
			$table,
		], ['action' => './manage/shop/shipping', 'method' => 'POST'] ),
		Html::create( 'div', $modalGradeTrigger, ['class' => 'buttonbar'] ),
	), ['class' => 'content-panel-inner'] ),
), ['class' => 'content-panel'] );

return $panelGrades.$modalGrade->render();
