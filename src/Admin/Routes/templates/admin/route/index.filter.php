<?php

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use View_Admin_Route as V;

/** @var array<string,array<string,string>> $words */
/** @var array<string,string> $filters */
/** @var ?array<int|string,object> $hits */
/** @var int $limit */
/** @var int[] $limits */

$w	= (object) $words['filter'];

$all		= ['' => $w->optAll];
$optMethod	= $all + array_combine( Logic_Admin_Route::METHODS, Logic_Admin_Route::METHODS );

$filterHits	= NULL === $hits ? '' : '
			<label for="input_hits">'.$w->labelHits.'</label>
			<select name="hits" id="input_hits" class="span12">'.HtmlElements::Options( $all + $words['hitsFilter'], $filters['hits'] ).'</select>';

return '
<div class="content-panel content-panel-filter">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<form action="./admin/route" method="get">
			<label for="input_search">'.$w->labelSearch.'</label>
			<input type="text" name="search" id="input_search" class="span12" value="'.V::escape( $filters['search'] ).'"/>
			<div class="row-fluid">
				<div class="span6">
					<label for="input_status">'.$w->labelStatus.'</label>
					<select name="status" id="input_status" class="span12">'.HtmlElements::Options( $all + $words['status'], $filters['status'] ).'</select>
				</div>
				<div class="span6">
					<label for="input_method">'.$w->labelMethod.'</label>
					<select name="method" id="input_method" class="span12">'.HtmlElements::Options( $optMethod, $filters['method'] ).'</select>
				</div>
			</div>
			<label for="input_type">'.$w->labelType.'</label>
			<select name="type" id="input_type" class="span12">'.HtmlElements::Options( $all + $words['type'], $filters['type'] ).'</select>
			<label for="input_regex">'.$w->labelRegex.'</label>
			<select name="regex" id="input_regex" class="span12">'.HtmlElements::Options( $all + $words['regex'], $filters['regex'] ).'</select>'.$filterHits.'
			<label for="input_limit">'.$w->labelLimit.'</label>
			<select name="limit" id="input_limit" class="span12">'.HtmlElements::Options( array_combine( $limits, $limits ), $limit ).'</select>
			<div class="buttonbar">
				<button type="submit" name="filter" value="1" class="btn btn-primary"><i class="fa fa-fw fa-search"></i>&nbsp;'.$w->buttonFilter.'</button>
				<a href="./admin/route?reset=1" class="btn btn-small">'.$w->buttonReset.'</a>
			</div>
		</form>
	</div>
</div>';
