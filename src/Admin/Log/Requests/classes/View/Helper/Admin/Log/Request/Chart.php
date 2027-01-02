<?php
declare(strict_types=1);

/**
 *	Renders column and bar charts as HTML, without any library.
 *	Each chart has a table with all values, so nothing depends on colors or hovering.
 */
class View_Helper_Admin_Log_Request_Chart
{
	/** @var	float	MIN_SHARE_FOR_GAP	Segments smaller than this share of the plot have no gap, otherwise the gap would hide them */
	protected const MIN_SHARE_FOR_GAP	= 0.025;

	protected array $words;

	/**
	 *	@param		array		$words		Words of locale admin/log/request
	 */
	public function __construct( array $words )
	{
		$this->words	= $words;
	}

	/**
	 *	Renders (stacked) columns over time.
	 *	@param		array<string,array{label: string, class: string}>	$series		Map of series, first one at the bottom
	 *	@param		array<object{label: string, tick: ?string, link: ?string, values: array<string,int|float|NULL>}>	$columns
	 *	@param		string		$title
	 *	@param		string		$unit
	 *	@return		string
	 */
	public function renderColumns( array $series, array $columns, string $title, string $unit = '' ): string
	{
		$max	= 0;
		foreach( $columns as $column )
			$max	= max( $max, array_sum( $column->values ) );
		if( 0 == $max )
			return $this->renderEmpty();

		[$top, $step]	= $this->getScale( (float) $max );
		$grid	= '';
		for( $value = 0; $value <= $top + $step / 2; $value += $step )
			$grid	.= '<div class="log-request-grid" style="bottom: '.$this->percent( $value, $top ).'"><span>'.$this->number( $value ).'</span></div>';

		$bars	= '';
		$ticks	= '';
		foreach( $columns as $column ){
			$sum		= array_sum( $column->values );
			$segments	= '';
			$rows		= [];
			foreach( array_reverse( $series, TRUE ) as $key => $item ){
				$value	= $column->values[$key] ?? NULL;
				$rows[]	= [$item['class'], $item['label'], NULL === $value ? '–' : $this->number( $value ).$unit];
				if( $value > 0 )
					$segments	.= '<i class="'.$item['class'].( $value / $top >= self::MIN_SHARE_FOR_GAP ? ' log-request-gap' : '' ).'" style="height: '.$this->percent( $value, $sum ).'"></i>';
			}
			$text	= $column->label.': '.join( ', ', array_map( static fn( array $row ) => $row[1].' '.$row[2], array_reverse( $rows ) ) );
			$stack	= '<span style="height: '.$this->percent( $sum, $top ).'">'.$segments.'</span>';
			$data	= ' class="log-request-column" data-title="'.$this->escape( $column->label ).'" data-rows="'.$this->escape( json_encode( $rows ) ).'" aria-label="'.$this->escape( $text ).'"';
			$bars	.= NULL !== $column->link
				? '<a href="'.$this->escape( $column->link ).'"'.$data.'>'.$stack.'</a>'
				: '<div tabindex="0" role="img"'.$data.'>'.$stack.'</div>';
			$ticks	.= '<div>'.( NULL !== $column->tick ? '<span>'.$this->escape( $column->tick ).'</span>' : '' ).'</div>';
		}

		return '
<div class="log-request-chart">
	'.( count( $series ) > 1 ? $this->renderLegend( $series ) : '' ).'
	<div class="log-request-plot" role="group" aria-label="'.$this->escape( $title ).'">'.$grid.'<div class="log-request-columns">'.$bars.'</div></div>
	<div class="log-request-ticks">'.$ticks.'</div>
	'.$this->renderColumnsTable( $series, $columns, $unit ).'
</div>';
	}

	/**
	 *	Renders horizontal bars.
	 *	@param		array<object{label: string, value: int, class: string, link: ?string}>	$bars
	 *	@return		string
	 */
	public function renderBars( array $bars ): string
	{
		$values	= array_map( static fn( object $bar ) => $bar->value, $bars );
		$sum	= array_sum( $values );
		if( 0 == $sum )
			return $this->renderEmpty();
		$max	= max( $values );
		$rows	= '';
		foreach( $bars as $bar ){
			$label	= $this->escape( $bar->label );
			$share	= View_Admin_Log_Request::formatNumber( $bar->value / $sum * 100, $this->words, 1 ).'&nbsp;%';
			$rows	.= '
	<tr>
		<th scope="row">'.( $bar->link ? '<a href="'.$this->escape( $bar->link ).'">'.$label.'</a>' : $label ).'</th>
		<td class="log-request-bar">'.( $bar->value > 0 ? '<i class="'.$bar->class.'" style="width: '.$this->percent( $bar->value, $max ).'"></i>' : '' ).'</td>
		<td class="log-request-number">'.$this->number( $bar->value ).'</td>
		<td class="log-request-number muted">'.$share.'</td>
	</tr>';
		}
		return '<table class="log-request-bars"><tbody>'.$rows.'</tbody></table>';
	}

	//  --  PROTECTED  --  //

	protected function escape( string $value ): string
	{
		return View_Admin_Log_Request::escape( $value );
	}

	/**
	 *	Returns upper end and step size of axis, using clean numbers.
	 *	@return		array{0: float, 1: float}
	 */
	protected function getScale( float $max ): array
	{
		$raw		= $max / 4;
		$magnitude	= 10 ** floor( log10( $raw ) );
		$step		= 10 * $magnitude;
		foreach( [1, 2, 5] as $factor ){
			if( $raw <= $factor * $magnitude ){
				$step	= $factor * $magnitude;
				break;
			}
		}
		$step	= max( 1., $step );																	//  only whole numbers
		return [ceil( $max / $step ) * $step, $step];
	}

	protected function number( float|int $value ): string
	{
		return View_Admin_Log_Request::formatNumber( $value, $this->words );
	}

	protected function percent( float|int $value, float|int $max ): string
	{
		return round( $value / $max * 100, 3 ).'%';
	}

	protected function renderColumnsTable( array $series, array $columns, string $unit ): string
	{
		$heads	= '<th>'.$this->words['index']['headPeriod'].'</th>';
		foreach( $series as $item )
			$heads	.= '<th class="log-request-number">'.$this->escape( $item['label'] ).'</th>';
		$rows	= '';
		foreach( $columns as $column ){
			$cells	= '<td>'.$this->escape( $column->label ).'</td>';
			foreach( $series as $key => $item ){
				$value	= $column->values[$key] ?? NULL;
				$cells	.= '<td class="log-request-number">'.( NULL === $value ? '&ndash;' : $this->number( $value ).$unit ).'</td>';
			}
			$rows	.= '<tr>'.$cells.'</tr>';
		}
		return '
	<details class="log-request-values">
		<summary>'.$this->words['index']['labelTable'].'</summary>
		<div><table class="table table-condensed table-striped"><thead><tr>'.$heads.'</tr></thead><tbody>'.$rows.'</tbody></table></div>
	</details>';
	}

	protected function renderEmpty(): string
	{
		return '<div class="log-request-empty muted">'.$this->words['index']['noData'].'</div>';
	}

	protected function renderLegend( array $series ): string
	{
		$list	= '';
		foreach( $series as $item )
			$list	.= '<li><i class="'.$item['class'].'"></i>'.$this->escape( $item['label'] ).'</li>';
		return '<ul class="log-request-legend">'.$list.'</ul>';
	}
}
