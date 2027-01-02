<?php

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\Common\UI\HTML\Tag as HtmlTag;
use CeusMedia\HydrogenFramework\Environment\Web;
use CeusMedia\HydrogenFramework\View;

/** @var Web $env */
/** @var View $view */
/** @var array<array<string,string>> $words */
/** @var Entity_Route $data */
/** @var string $token */
/** @var int $page */

$iconCancel		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-arrow-left"] );
$iconList		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-list"] );
$iconSave		= HtmlTag::create( 'i', '', ['class' => "fa fa-fw fa-check"] );

$w			= (object) $words['add'];

$optStatus	= $words['status'];
$optStatus	= HtmlElements::Options( $optStatus, $data->status );

$optRegex	= $words['regex'];
$optRegex	= HtmlElements::Options( $optRegex, $data->regex );

$optCode	= View_Admin_Route::getCodeOptions();
$optCode	= HtmlElements::Options( $optCode, $data->code ?: 301 );

$buttonsCancel	= HtmlTag::create( 'a', $iconList.'&nbsp;'.$w->buttonList, [
	'href'		=> './admin/route'.( $page > 0 ? '/'.$page : '' ),
	'class'		=> 'btn',
] );
$buttonsSave	= HtmlTag::create( 'button', $iconSave.'&nbsp;'.$w->buttonSave, [
	'type'		=> 'submit',
	'name'		=> 'save',
	'class'		=> 'btn btn-primary',
] );

return '<div class="content-panel">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<form action="./admin/route/add" method="post">
			<input type="hidden" name="token" value="'.$token.'"/>
			<div class="row-fluid">
				<div class="span9">
					<label for="input_title">'.$w->labelTitle.'</label>
					<input type="text" name="title" id="input_title" class="span12" value="'.htmlentities( $data->title, ENT_QUOTES, 'UTF-8' ).'"/>
				</div>
				<div class="span3">
					<label for="input_status">'.$w->labelStatus.'</label>
					<select name="status" id="input_status" class="span12">'.$optStatus.'</select>
				</div>
			</div>
			<div class="row-fluid">
				<div class="span3">
					<label for="input_regex">'.$w->labelRegex.'</label>
					<select name="regex" id="input_regex" class="span12">'.$optRegex.'</select>
				</div>
				<div class="span9">
					<label for="input_source">'.$w->labelSource.'</label>
					<input type="text" name="source" id="input_source" class="span12" value="'.htmlentities( $data->source, ENT_QUOTES, 'UTF-8' ).'"/>
				</div>
			</div>
			<div class="row-fluid">
				<div class="span3">
					<label for="input_code">'.$w->labelCode.'</label>
					<select name="code" id="input_code" class="span12">'.$optCode.'</select>
				</div>
				<div class="span9">
					<label for="input_target">'.$w->labelTarget.'</label>
					<input type="text" name="target" id="input_target" class="span12" value="'.htmlentities( $data->target, ENT_QUOTES, 'UTF-8' ).'"/>
				</div>
			</div>
			'.View_Admin_Route::renderRequestFields( $data, $words ).'
			<div class="buttonbar">
				'.$buttonsCancel.'
				'.$buttonsSave.'
			</div>
		</form>
	</div>
</div>';
