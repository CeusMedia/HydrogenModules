<?php

use View_Admin_Route as V;

/** @var array<string,array<string,string>> $words */
/** @var object $facts */
/** @var string $token */
/** @var int $page */

$w		= (object) $words['migrate'];

$steps	= [sprintf( $w->stepCopy, $facts->routes, $facts->active )];
if( $facts->existingActive > 0 )
	$steps[]	= sprintf( $w->stepExisting, $facts->existingActive );
$steps[]	= $w->stepSource;
$steps[]	= $w->stepFile;

$problems	= '';
if( [] !== $facts->problems ){
	$list	= [];
	foreach( $facts->problems as $problem )
		$list[]	= '<li>'.$w->{$problem}.'</li>';
	$sources	= [] === $facts->tooLong ? '' : '<p><code>'.join( '</code><br/><code>', array_map( V::escape( ... ), $facts->tooLong ) ).'</code></p>';
	$problems	= '<div class="alert alert-error"><p>'.$w->problems.'</p><ul>'.join( $list ).'</ul>'.$sources.'</div>';
}

$buttonSave	= [] !== $facts->problems ? '' : '<button type="submit" name="save" value="1" class="btn btn-primary"><i class="fa fa-fw fa-check"></i>&nbsp;'.$w->buttonSave.'</button>';

return '
<div class="content-panel">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<form action="./admin/route/migrate" method="post">
			<input type="hidden" name="token" value="'.$token.'"/>
			'.$problems.'
			<p>'.$w->intro.'</p>
			<ul><li>'.join( '</li><li>', $steps ).'</li></ul>
			<div class="alert alert-info">'.$w->hintInstaller.'</div>
			<div class="buttonbar">
				<a href="./admin/route'.( $page > 0 ? '/'.$page : '' ).'" class="btn"><i class="fa fa-fw fa-list"></i>&nbsp;'.$w->buttonList.'</a>
				'.$buttonSave.'
			</div>
		</form>
	</div>
</div>';
