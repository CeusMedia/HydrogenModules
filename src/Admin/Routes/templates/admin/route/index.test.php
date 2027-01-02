<?php

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use View_Admin_Route as V;

/** @var array<string,array<string,string>> $words */
/** @var object{address: string, method: string, ajax: int, result: ?object} $test */

$w	= (object) $words['test'];

$result	= '';
if( NULL !== $test->result ){
	$route	= $test->result->route;
	$lines	= [];
	if( $test->result->isFile )
		$lines[]	= $w->resultFile;
	if( NULL === $route )
		$lines[]	= $w->resultNone;
	else{
		$lines[]	= $w->resultRoute.'<br/><a href="./admin/route/edit/'.V::escape( (string) $route->routeId ).'"><code>'.V::escape( '' !== $route->source ? $route->source : '/' ).'</code></a>';
		$code		= $route->code >= 300 ? trim( $route->code.' '.V::getCodeText( $route->code ) ) : $words['type']['internal'];
		$lines[]	= '<strong>'.V::escape( $code ).'</strong>';
		if( $route->code < 400 )
			$lines[]	= $w->resultTarget.'<br/><code>'.V::escape( '' !== $test->result->target ? $test->result->target : '/' ).'</code>';
	}
	$class	= $test->result->isFile ? 'alert' : ( NULL === $route ? 'alert alert-info' : 'alert alert-success' );
	$result	= '<div class="route-test-result '.$class.'"><p>'.join( '</p><p>', $lines ).'</p></div>';
}

return '
<div class="content-panel content-panel-test">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<form action="./admin/route" method="get">
			<label for="input_test_address">'.$w->labelAddress.'</label>
			<input type="text" name="address" id="input_test_address" class="span12" placeholder="'.V::escape( $w->placeholderAddress ).'" value="'.V::escape( $test->address ).'"/>
			<label for="input_test_method">'.$w->labelMethod.'</label>
			<select name="method" id="input_test_method" class="span12">'.HtmlElements::Options( array_combine( Logic_Admin_Route::METHODS, Logic_Admin_Route::METHODS ), $test->method ).'</select>
			<label class="checkbox"><input type="checkbox" name="ajax" value="1"'.( $test->ajax ? ' checked="checked"' : '' ).'/> '.$w->labelAjax.'</label>
			'.$result.'
			<div class="buttonbar">
				<button type="submit" name="test" value="1" class="btn btn-primary"><i class="fa fa-fw fa-play"></i>&nbsp;'.$w->buttonTest.'</button>
			</div>
		</form>
	</div>
</div>';
