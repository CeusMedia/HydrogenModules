<?php /** @noinspection PhpMultipleClassDeclarationsInspection */
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use View_Admin_Log_Request as V;

/** @var WebEnvironment $env */
/** @var array<string,array<string,string>> $words */
/** @var string $range */
/** @var string[] $ranges */
/** @var object $statistics */
/** @var object $topLists */
/** @var bool $canList */

$w		= (object) $words['index'];
$total	= $statistics->total;
$chart	= new View_Helper_Admin_Log_Request_Chart( $words );

$getFilterLink	= static function( array $filters ) use ( $canList ): ?string{
	return $canList ? './admin/log/request/filter?'.http_build_query( $filters ) : NULL;
};
$dateFormat		= 'Y-m-d\TH:i';
$from			= $statistics->from->format( $dateFormat );

/*  --  SERIES  --  */
$statusSeries	= [];
foreach( ['s2', 's3', 's4', 's5', 's0'] as $key )
	if( 's0' !== $key || $total->s0 > 0 )
		$statusSeries[$key]	= ['label' => $words['status'][$key], 'class' => 'log-request-'.$key];
$errorSeries	= array_intersect_key( $statusSeries, ['s4' => 1, 's5' => 1] );
$timeSeries		= ['time' => ['label' => $w->labelTimeAverage, 'class' => 'log-request-time']];

/*  --  COLUMNS  --  */
$statusColumns	= [];
$errorColumns	= [];
$timeColumns	= [];
$count			= count( $statistics->buckets );
$interval		= (int) ceil( $count / 8 );
$nr				= 0;
foreach( $statistics->buckets as $start => $bucket ){
	$date	= new DateTime( $start );
	$end	= ( clone $date )->modify( match( $statistics->bucket ){
		'hour'		=> '+1 hour',
		'quarter'	=> '+6 hours',
		'day'		=> '+1 day',
		'week'		=> '+7 days',
	} )->modify( '-1 minute' );
	$label	= match( $statistics->bucket ){
		'hour', 'quarter'	=> $date->format( $words['format']['dateTime'] ).' – '.$end->format( 'H:i' ),
		'day'				=> $date->format( $words['format']['date'] ),
		'week'				=> $date->format( $words['format']['date'] ).' – '.$end->format( $words['format']['date'] ),
	};
	$tick	= match( $statistics->bucket ){
		'hour'		=> 0 === $nr % 3 ? $date->format( 'H:i' ) : NULL,
		'quarter'	=> '00' === $date->format( 'H' ) ? $date->format( $words['format']['dateShort'] ) : NULL,
		default		=> 0 === $nr % $interval ? $date->format( $words['format']['dateShort'] ) : NULL,
	};
	$filter		= ['from' => $date->format( $dateFormat ), 'until' => $end->format( $dateFormat )];
	$hasEntries	= NULL !== $topLists->since && $end >= $topLists->since;							//  logged requests are not removed yet
	$getLink	= static fn( array $more, bool $hasValues ) => $hasEntries && $hasValues ? $getFilterLink( $filter + $more ) : NULL;

	$statusColumns[]	= (object) [
		'label'		=> $label,
		'tick'		=> $tick,
		'link'		=> $getLink( [], $bucket->requests > 0 ),
		'values'	=> array_intersect_key( (array) $bucket, $statusSeries ),
	];
	$errorColumns[]		= (object) [
		'label'		=> $label,
		'tick'		=> $tick,
		'link'		=> $getLink( ['status' => 'errors'], $bucket->s4 + $bucket->s5 > 0 ),
		'values'	=> array_intersect_key( (array) $bucket, $errorSeries ),
	];
	$timeColumns[]		= (object) [
		'label'		=> $label,
		'tick'		=> $tick,
		'link'		=> NULL,
		'values'	=> ['time' => $bucket->timed ? $bucket->timeSum / $bucket->timed : NULL],
	];
	$nr++;
}

/*  --  BARS  --  */
$codeBars	= [];
foreach( $statistics->codes as $code => $number ){
	$class	= intdiv( $code, 100 );
	$codeBars[]	= (object) [
		'label'	=> $code ? trim( $code.' '.V::getStatusText( $code ) ) : $words['status']['s0'],
		'value'	=> $number,
		'class'	=> 'log-request-s'.( $class >= 2 && $class <= 5 ? $class : 0 ),
		'link'	=> $getFilterLink( ['status' => $code ?: 'noResponse', 'from' => $from] ),
	];
}
usort( $codeBars, static fn( object $a, object $b ) => $b->value <=> $a->value );

$timeBars	= [];
$slow		= $total->timed - $total->time100 - $total->time300 - $total->time1000 - $total->time3000;
foreach( ['time100' => $total->time100, 'time300' => $total->time300, 'time1000' => $total->time1000, 'time3000' => $total->time3000, 'timeMore' => $slow] as $key => $number )
	$timeBars[]	= (object) ['label' => $w->{$key}, 'value' => $number, 'class' => 'log-request-time', 'link' => NULL];

/*  --  TILES  --  */
$getShare	= static fn( object $summary, int $number ) => $summary->requests ? $number / $summary->requests * 100 : 0;
$getTime	= static fn( object $summary ) => $summary->timed ? $summary->timeSum / $summary->timed : NULL;
$previous	= $statistics->previous && $statistics->previous->requests ? $statistics->previous : NULL;
$renderTile	= static function( string $label, string $value, string $info, string $before ) use ( $previous, $w ): string{
	return '
	<div class="log-request-tile">
		<div class="log-request-tile-label">'.$label.'</div>
		<div class="log-request-tile-value">'.$value.'</div>
		<div class="log-request-tile-info">'.( '' !== $info ? $info.'<br/>' : '' ).( $previous ? sprintf( $w->labelPrevious, $before ) : '&nbsp;' ).'</div>
	</div>';
};
$number		= static fn( int|float $value, int $decimals = 0 ) => V::formatNumber( $value, $words, $decimals );
$percent	= static fn( object $summary, int $value ) => $number( $getShare( $summary, $value ), 1 ).'&nbsp;%';
$tiles		= join( [
	$renderTile( $w->tileRequests, $number( $total->requests ), $total->s0 ? sprintf( $w->infoWithoutResponse, $number( $total->s0 ) ) : '&nbsp;', $previous ? $number( $previous->requests ) : '' ),
	$renderTile( $w->tileClientErrors, $number( $total->s4 ), sprintf( $w->infoShare, $percent( $total, $total->s4 ) ), $previous ? $percent( $previous, $previous->s4 ) : '' ),
	$renderTile( $w->tileServerErrors, $number( $total->s5 ), sprintf( $w->infoShare, $percent( $total, $total->s5 ) ), $previous ? $percent( $previous, $previous->s5 ) : '' ),
	$renderTile( $w->tileTime, V::formatTime( $getTime( $total ), $words ), sprintf( $w->infoSlowest, V::formatTime( $total->timed ? $total->timeMax : NULL, $words ) ), $previous ? V::formatTime( $getTime( $previous ), $words ) : '' ),
] );

/*  --  TOP LISTS  --  */
$renderTable	= static function( array $rows, array $heads, callable $renderRow ) use ( $w ): string{
	if( [] === $rows )
		return '<div class="log-request-empty muted">'.$w->noData.'</div>';
	$headCells	= '';
	foreach( $heads as $nr => $head )
		$headCells	.= '<th'.( $nr ? ' class="log-request-number"' : '' ).'>'.$head.'</th>';
	$list	= '';
	foreach( $rows as $row )
		$list	.= '<tr><td>'.join( '</td><td class="log-request-number">', $renderRow( $row ) ).'</td></tr>';
	return '<table class="table table-condensed table-striped log-request-top"><thead><tr>'.$headCells.'</tr></thead><tbody>'.$list.'</tbody></table>';
};
$renderLink		= static function( string $label, array $filters ) use ( $getFilterLink, $from ): string{
	$link	= $getFilterLink( $filters + ['from' => $from] );
	$label	= V::escape( $label );
	return $link ? '<a href="'.V::escape( $link ).'" title="'.$label.'">'.$label.'</a>' : '<span title="'.$label.'">'.$label.'</span>';
};
$tablePaths		= $renderTable( $topLists->paths, [$w->headPath, $w->headRequests], static fn( object $row ) => [
	$renderLink( $row->path, ['url' => $row->path] ),
	$number( (int) $row->requests ),
] );
$tableErrors	= $renderTable( $topLists->errors, [$w->headPath, $w->headStatus, $w->headRequests], static fn( object $row ) => [
	$renderLink( $row->path, ['url' => $row->path, 'status' => (int) $row->responseCode] ),
	V::renderStatus( $row->responseCode, '' ),
	$number( (int) $row->requests ),
] );
$tableSlow		= $renderTable( $topLists->slow, [$w->headPath, $w->headRequests, $w->headTime], static fn( object $row ) => [
	$renderLink( $row->path, ['url' => $row->path] ),
	$number( (int) $row->requests ),
	V::formatTime( $row->time, $words ),
] );
$tableIps		= $renderTable( $topLists->ips, [$w->headIp, $w->headRequests, $w->headErrors], static fn( object $row ) => [
	$renderLink( $row->ip, ['ip' => $row->ip] ),
	$number( (int) $row->requests ),
	$number( (int) $row->errors ),
] );

/*  --  NOTES  --  */
$notes	= [];
if( $statistics->first && $statistics->first->format( 'Y-m-d' ) > $statistics->from->format( 'Y-m-d' ) )
	$notes[]	= sprintf( $w->noteFirst, $statistics->first->format( $words['format']['date'] ) );
if( $topLists->since && $topLists->since->format( 'Y-m-d' ) > $statistics->from->format( 'Y-m-d' ) )
	$notes[]	= sprintf( $w->noteSince, $topLists->since->format( $words['format']['date'] ) );
$notes	= $notes ? '<p class="muted"><small>'.join( '<br/>', $notes ).'</small></p>' : '';

$buttons	= '';
foreach( $ranges as $key )
	$buttons	.= '<a href="./admin/log/request/index/'.$key.'" class="btn'.( $key === $range ? ' active" aria-current="true' : '' ).'">'.$words['ranges'][$key].'</a>';

$renderPanel	= static fn( string $heading, string $content ) => '
<div class="content-panel">
	<h3>'.$heading.'</h3>
	<div class="content-panel-inner">'.$content.'</div>
</div>';
$renderRow		= static fn( string $left, string $right ) => '
<div class="row-fluid">
	<div class="span6">'.$left.'</div>
	<div class="span6">'.$right.'</div>
</div>';

return V::renderTabs( $env, $words, '' ).'
<div class="log-request-dashboard">
	<div class="btn-group log-request-ranges">'.$buttons.'</div>
	<div class="log-request-tiles">'.$tiles.'</div>
	'.$renderPanel( $w->headingStatus, $chart->renderColumns( $statusSeries, $statusColumns, $w->headingStatus ) ).'
	'.$renderRow(
		$renderPanel( $w->headingErrors, $chart->renderColumns( $errorSeries, $errorColumns, $w->headingErrors ) ),
		$renderPanel( $w->headingTime, $chart->renderColumns( $timeSeries, $timeColumns, $w->labelTimeAverage, ' ms' ) )
	).'
	'.$renderRow(
		$renderPanel( $w->headingCodes, $chart->renderBars( $codeBars ) ),
		$renderPanel( $w->headingTimes, $chart->renderBars( $timeBars ) )
	).'
	'.$renderRow(
		$renderPanel( $w->headingTopPaths, $tablePaths ),
		$renderPanel( $w->headingTopErrors, $tableErrors )
	).'
	'.$renderRow(
		$renderPanel( $w->headingTopSlow, $tableSlow ),
		$renderPanel( $w->headingTopIps, $tableIps )
	).'
	'.$notes.'
</div>';
