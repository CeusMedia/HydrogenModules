<?php

use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use View_Manage_Shop_Report as V;

/** @var WebEnvironment $env */
/** @var array<int,object{year: int, orders: int, unpriced: int, turnover: float, turnoverTaxed: float}> $years */
/** @var ?float $factor */
/** @var array<string,array<string,string>> $words */

$w		= (object) $words['index'];
$tabs	= V::renderTabs( $env, 'report' );

if( !$years )
	return $tabs.'<div class="alert alert-info"><em>'.$w->noEntries.'</em></div>';

$renderRow	= static function( string $label, float $orders, float $turnover, float $turnoverTaxed, string $tag = 'td' ): string{
	$cells	= [
		number_format( $orders, 0, ',', '.' ),
		V::formatPrice( $turnover ),
		V::formatPrice( $turnoverTaxed ),
		$orders > 0 ? V::formatPrice( $turnoverTaxed / $orders ) : '-',
	];
	return '<tr><th>'.$label.'</th><'.$tag.' class="cell-order-price">'.join( '</'.$tag.'><'.$tag.' class="cell-order-price">', $cells ).'</'.$tag.'></tr>';
};

$rows	= [];
foreach( array_reverse( $years ) as $year )
	$rows[]	= $renderRow( (string) $year->year, $year->orders, $year->turnover, $year->turnoverTaxed );

$current	= $years[(int) date( 'Y' )] ?? NULL;
if( NULL !== $factor && NULL !== $current )
	array_unshift( $rows, $renderRow(
		'<em>'.sprintf( $w->labelProjection, $current->year ).'</em>',
		$current->orders * $factor,
		$current->turnover * $factor,
		$current->turnoverTaxed * $factor
	) );

$sum		= static fn( string $key ): float => array_sum( array_column( $years, $key ) );
$rowSum		= $renderRow( $w->labelSum, $sum( 'orders' ), $sum( 'turnover' ), $sum( 'turnoverTaxed' ), 'th' );
$unpriced	= (int) $sum( 'unpriced' );
$hints		= [$w->hintStates];
if( $unpriced )
	$hints[]	= sprintf( $w->hintUnpriced, number_format( $unpriced, 0, ',', '.' ) );

return $tabs.'
<h3>'.$w->heading.'</h3>
<div class="row-fluid">
	<div class="span5">
		<div class="content-panel">
			<div class="content-panel-inner">
				'.V::renderChart( array_column( $years, 'orders', 'year' ), $w->titleChartOrders, $w->labelAverage ).'
				'.V::renderChart( array_column( $years, 'turnover', 'year' ), $w->titleChartTurnover, $w->labelAverage, ' €' ).'
			</div>
		</div>
	</div>
	<div class="span7">
		<div class="content-panel content-panel-table">
			<div class="content-panel-inner">
				<div class="shop-list shop-years">
					<table class="table table-condensed table-striped">
						<thead><tr>
							<th>'.$w->labelYear.'</th>
							<th class="cell-order-price">'.$w->labelOrders.'</th>
							<th class="cell-order-price">'.$w->labelTurnoverNet.'</th>
							<th class="cell-order-price">'.$w->labelTurnoverGross.'</th>
							<th class="cell-order-price">'.$w->labelPerOrder.'</th>
						</tr></thead>
						<tbody>'.join( $rows ).'</tbody>
						<tfoot>'.$rowSum.'</tfoot>
					</table>
				</div>
				<p><small class="muted">'.join( '<br/>', $hints ).'</small></p>
			</div>
		</div>
	</div>
</div>';
