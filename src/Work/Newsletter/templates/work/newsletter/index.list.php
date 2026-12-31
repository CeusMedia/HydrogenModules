<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

use CeusMedia\Bootstrap\Modal\Trigger as ModalTrigger;
use CeusMedia\Bootstrap\Nav\PageControl;
use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\View;
use View_Helper_Bootstrap_Modal_Trigger as BootstrapModalTrigger;

/** @var Environment $env */
/** @var View $view */
/** @var object $words */
/** @var object[] $newsletters */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var ?Logic_Limiter $limiter */

$w		= (object) $words->index;

$statusIcons		= [
	-1		=> 'remove',
	0		=> 'star',
	1		=> 'check',
	2		=> 'clock-o',
	3		=> 'globe',
];
$statusColors	= [
	-1		=> "error",
	0		=> "warning",
	1		=> "success",
	2		=> "warning",
	3		=> "info",
];

extract( $view->populateTexts( ['noneExisting', 'noneFound'], 'html/work/newsletter/index/list/' ) );

$list		= $textNoneExisting;
if( $total ){
	$list		= $textNoneFound;
	if( $newsletters ){
		$list	= [];
		foreach( $newsletters as $newsletter ){
			$attributes		= ['href' => './work/newsletter/edit/'.$newsletter->newsletterId];
			$link			= HtmlTag::create( 'a', $newsletter->title, $attributes );
			$iconStatus		= HtmlTag::create( 'i', "", ['class' => 'fa fa-fw fa-'.$statusIcons[$newsletter->status]] );
			$cellLink		= HtmlTag::create( 'td', $link );
			$cellStatus		= HtmlTag::create( 'td', $iconStatus.' '.$words->states[$newsletter->status] );
			$cellCreated	= HtmlTag::create( 'td', date( 'd.m.Y', $newsletter->createdAt ) );
			$cellModified	= HtmlTag::create( 'td', $newsletter->modifiedAt ? date( 'd.m.Y', $newsletter->modifiedAt ) : '-' );
			$cellSent		= HtmlTag::create( 'td', $newsletter->sentAt ? date( 'd.m.Y', $newsletter->sentAt ) : '-' );
			$rowColor		= $statusColors[$newsletter->status];
			$cells			= [$cellLink, $cellStatus, $cellCreated, $cellModified, $cellSent];
			$attributes		= ['class' => $rowColor];
			$list[]			= HtmlTag::create( 'tr', $cells, $attributes );
		}
		$tableRows		= join( $list );
		$tableHeads		= HtmlElements::TableHeads( [$w->columnTitle, $w->columnStatus, $w->columnCreatedAt, $w->columnModifiedAt, $w->columnSentAt] );
		$tableColumns	= HtmlElements::ColumnGroup( ['', '140px', '120px', '120px', '120px'] );
		$tableHead		= HtmlTag::create( 'thead', $tableHeads );
		$tableBody		= HtmlTag::create( 'tbody', $tableRows );
		$list			= HtmlTag::create( 'table', $tableColumns.$tableHead.$tableBody, ['class' => 'table table-condensed table-hover table-striped'] );
	}
}
$iconAdd	= HtmlTag::create( 'i', '', ['class' => 'fa fa-fw fa-plus'] ).'&nbsp;';

/*$buttonAdd	= HtmlTag::create( 'a', $iconAdd.$w->link_add, [
	'href'	=> './work/newsletter/add',
	'class'	=> 'btn btn-small btn-success btn-small'
] );*/

$buttonAdd	= BootstrapModalTrigger::create( $env )
	->setId( 'modal-add-trigger' )
	->setModalId( 'modal-add' )
	->setLabel( $iconAdd.$w->link_add )
	->setAttributes( ['class' => 'btn btn-success'] )
	->render();

if( $limiter && $limiter->denies( 'Work.Newsletter.Newsletter:maxItems', count( $newsletters ) + 1 ) ){
	$buttonAdd	= HtmlTag::create( 'button', $iconAdd.$w->link_add, [
		'class'		=> 'btn btn-small btn-success disabled',
		'onclick'	=> 'alert("'.addslashes( $w->alertDemoLimit ).'")',
	] );
}

$pagination	= new PageControl( './work/newsletter', $page, $pages );

$panelFilter	= $view->loadTemplateFile( 'work/newsletter/index.filter.php', ['inlineFilter' => TRUE] );

return '
<div class="content-panel">
	<h3>'.$words->index->heading.'</h3>
	<div class="content-panel-inner">
		'.$panelFilter.'
		'.$list.'
		<div class="buttonbar">
			'.$buttonAdd.'
			'.$pagination.'
		</div>
	</div>
</div>';
