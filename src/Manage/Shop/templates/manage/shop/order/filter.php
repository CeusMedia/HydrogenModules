<?php

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use View_Manage_Shop as V;

/** @var array<string,array<string|string>> $words */
/** @var array{customer: string, status: int[], order: string} $filters */

$w			= (object) $words['filter'];

$optStatus	= HtmlElements::Options( $words['states'], $filters['status'] );
$optOrder	= HtmlElements::Options( $words['filter-orders'], $filters['order'] );

return '
<div class="content-panel content-panel-filter">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<form action="./manage/shop/order/filter" method="post">
			<label for="input_customer">'.$w->labelCustomer.'</label>
			<input class="span12" type="text" name="customer" id="input_customer" value="'.V::escape( $filters['customer'] ).'"/>
			<label for="input_status">'.$w->labelStatus.'</label>
			<select class="span12" name="status[]" id="input_status" multiple="multiple" size="'.count( $words['states'] ).'">'.$optStatus.'</select>
			<p><small class="muted">'.$w->hintStatus.'</small></p>
			<label for="input_order">'.$w->labelOrder.'</label>
			<select class="span12" name="order" id="input_order">'.$optOrder.'</select>
			<div class="buttonbar">
				<button type="submit" name="filter" value="1" class="btn btn-primary"><i class="fa fa-fw fa-search"></i>&nbsp;'.$w->buttonFilter.'</button>
				<a href="./manage/shop/order/filter/reset" class="btn btn-small">'.$w->buttonReset.'</a>
			</div>
		</form>
	</div>
</div>';
