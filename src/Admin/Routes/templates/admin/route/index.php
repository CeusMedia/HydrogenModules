<?php

use CeusMedia\Bootstrap\Nav\PageControl;
use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web;
use CeusMedia\HydrogenFramework\View;

/** @var Web $env */
/** @var View $view */
/** @var array<array<string,string>> $words */
/** @var object[] $routes */
/** @var ?string $frontendUrl */
/** @var int $total */
/** @var int $count */
/** @var bool $canMigrate */
/** @var int $page */
/** @var int $pages */
/** @var ?array<int|string,object> $hits */
/** @var array<string,string> $filters */
/** @var object{address: string, method: string, ajax: int, result: ?object} $test */

$w			= (object) $words['index'];

$iconAdd	= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-plus'] );

$table		= HtmlTag::create( 'div', '<em>'.( $total ? $w->noMatches : $w->noEntries ).'</em>', ['class' => 'alert alert-info'] );
if( $routes ){
	$rows	= [];
	foreach( $routes as $id => $route ){
		$code	= $route->code ? HtmlTag::create( 'abbr', (string) $route->code, ['title' => View_Admin_Route::getCodeText( $route->code )] ) : '-';
		$status	= $words['status'][$route->status ? 1 : 0];
		$status	= HtmlTag::create( 'span', $status, ['class' => 'label '.( $route->status ? 'label-success' : 'label-important' )] );

		$buttons = [];
		if( !$route->regex && $frontendUrl )
			$buttons[]	= HtmlTag::create( 'a', '<i class="icon-eye-open"></i>', ['href' => $frontendUrl.$route->source, 'target' => '_blank', 'rel' => 'noopener', 'class' => 'btn btn-mini'] );
		$buttons[]	= HtmlTag::create( 'a', '<i class="fa fa-fw fa-pencil"></i>', ['href' => './admin/route/edit/'.$id, 'class' => 'btn btn-mini'] );
		$buttons	= HtmlTag::create( 'div', $buttons, ['class' => 'btn-group pull-right'] );

		$request	= $route->methods ?: $w->allMethods;
		if( $route->ajax )
			$request	.= ' + '.$w->ajax;
		$isTested	= (string) $id === (string) ( $test->result?->route?->routeId ?? '' );

		$rows[]	= HtmlTag::create( 'tr', [
			HtmlTag::create( 'td', $status, ['class' => 'cell-route-status'] ),
			HtmlTag::create( 'td', $code, ['class' => 'cell-route-code'] ),
			HtmlTag::create( 'td', htmlentities( $route->source, ENT_QUOTES, 'UTF-8' ), ['class' => 'cell-route-source autocut'] ),
			HtmlTag::create( 'td', htmlentities( $route->target, ENT_QUOTES, 'UTF-8' ), ['class' => 'cell-route-target autocut'] ),
			HtmlTag::create( 'td', View_Admin_Route::escape( $request ), ['class' => 'cell-route-request'] ),
			NULL !== $hits ? HtmlTag::create( 'td', View_Admin_Route::renderHits( $hits[$id], $words ), ['class' => 'cell-route-hits'] ) : '',
			HtmlTag::create( 'td', $buttons, ['class' => 'cell-route-actions'] ),
		], ['class' => $isTested ? 'info' : NULL] );
	}
	$widths		= NULL !== $hits ? ["8%", "7%", "", "", "12%", "17%", "9%"] : ["8%", "7%", "", "", "15%", "9%"];
	$heads		= [$w->headStatus, $w->headCode, $w->headSource, $w->headTarget, $w->headRequest, ''];
	if( NULL !== $hits )
		array_splice( $heads, 5, 0, [$w->headHits] );
	$colgroup	= HtmlElements::ColumnGroup( ...$widths );
	$thead		= HtmlTag::create( 'thead', HtmlElements::TableHeads( $heads ) );
	$tbody		= HtmlTag::create( 'tbody', $rows );
	$table		= HtmlTag::create( 'table', $colgroup.$thead.$tbody, ['class' => 'table table-striped table-condensed table-fixed'] );
}

$hint		= '';
if( NULL !== $hits ){
	$firstHits	= array_filter( array_column( $hits, 'firstHitAt' ) );
	$hint		= $firstHits ? sprintf( $words['hits']['since'], date( $words['hits']['formatDate'], min( $firstHits ) ) ) : $words['hits']['empty'];
	$hint		= '<p><small class="muted">'.$hint.'</small></p>';
}

$pagination	= $pages > 1 ? ( new PageControl( './admin/route', $page, $pages ) )->render() : '';

$buttonAdd	= HtmlTag::create( 'a', $iconAdd.'&nbsp;'.$w->buttonAdd, [
	'href'	=> './admin/route/add',
	'class'	=> 'btn btn-success',
] );

$buttonMigrate	= !$canMigrate ? '' : HtmlTag::create( 'a', '<i class="fa fa-fw fa-database"></i>&nbsp;'.$w->buttonMigrate, [
	'href'	=> './admin/route/migrate',
	'class'	=> 'btn btn-small',
] );

return '
<style>
.route-list {
	overflow-x: auto;
	}
.route-list table {
	min-width: 680px;
	}
.route-list-footer .pagination {
	float: right;
	margin: 0;
	}
.cell-route-hits {
	white-space: nowrap;
	}
.cell-route-actions {
	text-align: right;
	}
.route-test-result {
	padding-right: 14px;
	}
.route-test-result code {
	white-space: normal;
	overflow-wrap: anywhere;
	}
</style>
<div class="row-fluid">
	<div class="span3">
		'.$view->loadTemplateFile( 'admin/route/index.filter.php' ).'
		'.$view->loadTemplateFile( 'admin/route/index.test.php' ).'
	</div>
	<div class="span9">
		<div class="content-panel content-panel-table">
			<h3>'.$w->heading.' <small>'.sprintf( $w->count, $count, $total ).'</small></h3>
			<div class="content-panel-inner">
				<div class="route-list">'.$table.'</div>
				'.$hint.'
				<div class="buttonbar route-list-footer">
					'.$pagination.'
					'.$buttonAdd.'
					'.$buttonMigrate.'
				</div>
			</div>
		</div>
	</div>
</div>';
