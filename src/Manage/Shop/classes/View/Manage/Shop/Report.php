<?php

class View_Manage_Shop_Report extends View_Manage_Shop
{
	protected const CHART_WIDTH		= 520;
	protected const CHART_HEIGHT	= 210;
	protected const CHART_LEFT		= 64;
	protected const CHART_TOP		= 12;
	protected const CHART_BOTTOM	= 26;

	public function index(): void
	{
	}

	/**
	 *	Renders bar chart as SVG: one bar per year and a line showing the average of all finished years until then.
	 *	@param		array<int,int|float>	$values			Map of years and values
	 *	@param		string					$title
	 *	@param		string					$labelAverage
	 *	@param		string					$unit			Unit to append to values
	 *	@return		string
	 */
	public static function renderChart( array $values, string $title, string $labelAverage, string $unit = '' ): string
	{
		if( [] === $values )
			return '';
		$format	= static fn( float $value ): string => number_format( $value, 0, ',', '.' ).$unit;
		$step	= self::getScaleStep( (float) max( $values ) );
		$max	= max( 1, ceil( max( $values ) / $step ) ) * $step;
		$height	= self::CHART_HEIGHT - self::CHART_TOP - self::CHART_BOTTOM;
		$slot	= ( self::CHART_WIDTH - self::CHART_LEFT ) / count( $values );
		$width	= min( 24, $slot * 0.66 );
		$getY	= static fn( float $value ): float => round( self::CHART_TOP + $height * ( 1 - $value / $max ), 1 );
		$base	= $getY( 0 );

		$grid	= '';
		for( $value = 0; $value <= $max; $value += $step )
			$grid	.= vsprintf( '<line class="chart-grid" x1="%1$d" x2="%2$d" y1="%3$s" y2="%3$s"/><text x="%4$d" y="%5$s" text-anchor="end">%6$s</text>', [
				self::CHART_LEFT, self::CHART_WIDTH, $getY( $value ), self::CHART_LEFT - 8, $getY( $value ) + 4, $format( $value )
			] );

		$bars		= '';
		$points		= [];
		$sum		= 0;
		$nr			= 0;
		$interval	= (int) ceil( 40 / $slot );														//  keep labels from overlapping
		foreach( $values as $year => $value ){
			$sum		+= $value;
			$average	= $year < (int) date( 'Y' ) ? $sum / ( $nr + 1 ) : NULL;						//  current year is not finished
			$left		= self::CHART_LEFT + $slot * $nr;
			$center		= round( $left + $slot / 2, 1 );
			if( NULL !== $average )
				$points[]	= $center.','.$getY( $average );
			$x			= round( $center - $width / 2, 1 );
			$y			= $getY( $value );
			$radius		= min( 4, $base - $y );
			$bars		.= '<g class="chart-item"><title>'.self::escape( $year.': '.$format( $value ).( NULL !== $average ? "\n".$labelAverage.': '.$format( $average ) : '' ) ).'</title>'
				.sprintf( '<rect class="chart-target" x="%s" y="%d" width="%s" height="%d"/>', round( $left, 1 ), self::CHART_TOP, round( $slot, 1 ), $height )
				.( $value > 0 ? vsprintf( '<path class="chart-bar" d="M%1$s %2$sV%3$sq0 -%4$s %4$s -%4$sH%5$sq%4$s 0 %4$s %4$sV%2$sz"/>', [
					$x, $base, $y + $radius, $radius, round( $x + $width - $radius, 1 )
				] ) : '' ).'</g>';
			if( 0 === ( count( $values ) - 1 - $nr ) % $interval )
				$bars	.= '<text x="'.$center.'" y="'.( self::CHART_HEIGHT - 8 ).'" text-anchor="middle">'.$year.'</text>';
			$nr++;
		}
		return '
<figure class="shop-chart">
	<figcaption>
		<strong>'.self::escape( $title ).'</strong>
		<span><i class="chart-key-bar"></i> '.self::escape( $title ).'</span>
		<span><i class="chart-key-line"></i> '.self::escape( $labelAverage ).'</span>
	</figcaption>
	<svg viewBox="0 0 '.self::CHART_WIDTH.' '.self::CHART_HEIGHT.'" role="img" aria-label="'.self::escape( $title ).'">
		'.$grid.$bars.'
		<polyline class="chart-line" points="'.join( ' ', $points ).'"/>
	</svg>
</figure>';
	}

	/**
	 *	Returns round distance of grid lines, resulting in up to 5 lines.
	 *	@param		float		$max		Highest value
	 *	@return		int
	 */
	protected static function getScaleStep( float $max ): int
	{
		$power	= 10 ** max( 0, (int) floor( log10( max( 1, $max / 4 ) ) ) );
		foreach( [1, 2, 5, 10] as $factor )
			if( $max <= 4 * $factor * $power )
				return (int) ( $factor * $power );
		return (int) ( 10 * $power );
	}
}
