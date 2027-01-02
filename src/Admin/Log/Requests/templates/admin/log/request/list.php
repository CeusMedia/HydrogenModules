<?php
declare(strict_types=1);

use CeusMedia\Bootstrap\Nav\PageControl;
use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use CeusMedia\HydrogenFramework\View;
use View_Admin_Log_Request as V;

/** @var WebEnvironment $env */
/** @var View $view */
/** @var array<string,array<string,string>> $words */
/** @var object[] $requests */
/** @var array<int|string,string> $users */
/** @var int $page */
/** @var int $pages */
/** @var int $total */
/** @var bool $canView */

$w		= (object) $words['list'];

$rows	= '';
foreach( $requests as $request ){
	$date	= new DateTime( $request->timestamp );
	$path	= (string) $request->url;
	if( 'CLI' === $request->method ){
		$data		= json_decode( $request->request ?? '', TRUE );
		$commands	= is_array( $data ) ? ( $data['commands'] ?? [] ) : [];
		$path		= is_array( $commands ) && $commands ? join( ' ', array_filter( $commands, 'is_scalar' ) ) : $w->labelJob;
	}
	$label	= V::escape( $path );
	if( $canView )
		$label	= '<a href="./admin/log/request/view/'.(int) $request->requestId.'">'.$label.'</a>';
	$user	= isset( $users[$request->requestId] ) ? '<br/><small class="muted"><i class="fa fa-user"></i> '.V::escape( $users[$request->requestId] ).'</small>' : '';
	$rows	.= '
			<tr>
				<td>'.V::renderStatus( $request->responseCode, $words['status']['s0'] ).'</td>
				<td><small>'.V::escape( $request->method ).'</small></td>
				<td class="log-request-url" title="'.V::escape( $path ).'">'.$label.'</td>
				<td class="log-request-number">'.V::formatTime( $request->responseTime, $words ).'</td>
				<td>'.V::escape( $request->ip ).$user.'</td>
				<td>'.$date->format( $words['format']['date'] ).'&nbsp;<small class="muted">'.$date->format( 'H:i:s' ).'</small></td>
			</tr>';
}

$content	= '<div class="alert alert-info">'.$w->noEntries.'</div>';
if( '' !== $rows ){
	$pagination	= $pages > 1 ? ( new PageControl( './admin/log/request/list', $page, $pages ) )->render() : '';
	$content	= '
		<table class="table table-striped table-condensed log-request-list">
			<colgroup><col width="56"/><col width="56"/><col/><col width="80"/><col width="150"/><col width="150"/></colgroup>
			<thead>
				<tr>
					<th>'.$w->headStatus.'</th>
					<th>'.$w->headMethod.'</th>
					<th>'.$w->headUrl.'</th>
					<th class="log-request-number">'.$w->headTime.'</th>
					<th>'.$w->headIp.'</th>
					<th>'.$w->headDate.'</th>
				</tr>
			</thead>
			<tbody>'.$rows.'
			</tbody>
		</table>
		<div class="buttonbar">'.$pagination.'</div>';
}

return V::renderTabs( $env, $words, '/list' ).'
<div class="row-fluid">
	<div class="span3">'.$view->loadTemplateFile( 'admin/log/request/list.filter.php' ).'</div>
	<div class="span9">
		<div class="content-panel">
			<h3>'.$w->heading.' <small>('.V::formatNumber( $total, $words ).')</small></h3>
			<div class="content-panel-inner">'.$content.'
			</div>
		</div>
	</div>
</div>';
