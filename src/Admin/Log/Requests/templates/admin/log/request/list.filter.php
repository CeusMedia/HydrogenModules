<?php
declare(strict_types=1);

use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use View_Admin_Log_Request as V;

/** @var array<string,array<string,string>> $words */
/** @var array<string,string> $filters */
/** @var string[] $methods */
/** @var int[] $limits */
/** @var int $limit */

$w	= (object) $words['list.filter'];

$optStatus	= ['' => $w->optAll] + $words['statusFilter'];
if( '' !== $filters['status'] && !array_key_exists( $filters['status'], $optStatus ) )
	$optStatus[$filters['status']]	= trim( $filters['status'].' '.V::getStatusText( (int) $filters['status'] ) );
foreach( $optStatus as $key => $label )
	$optStatus[$key]	= V::escape( $label );

$optMethod	= ['' => $w->optMethodHttp, 'all' => $w->optMethodAll];
foreach( $methods as $method )
	$optMethod[V::escape( $method )]	= V::escape( 'CLI' === $method ? $w->optMethodCli : $method );

$optTime	= ['' => $w->optAll, '100' => '≥ 100 ms', '300' => '≥ 300 ms', '1000' => '≥ 1 s', '3000' => '≥ 3 s'];
$optLimit	= array_combine( $limits, $limits );

$session	= '' === $filters['sessionId'] ? '' : '
			<label for="input_sessionId">'.$w->labelSession.'</label>
			<input type="text" name="sessionId" id="input_sessionId" class="span12" value="'.V::escape( $filters['sessionId'] ).'"/>';

return '
<div class="content-panel">
	<h3>'.$w->heading.'</h3>
	<div class="content-panel-inner">
		<form action="./admin/log/request/filter" method="post">
			<label for="input_url">'.$w->labelUrl.'</label>
			<input type="text" name="url" id="input_url" class="span12" value="'.V::escape( $filters['url'] ).'"/>
			<label for="input_status">'.$w->labelStatus.'</label>
			<select name="status" id="input_status" class="span12">'.HtmlElements::Options( $optStatus, $filters['status'] ).'</select>
			<label for="input_method">'.$w->labelMethod.'</label>
			<select name="method" id="input_method" class="span12">'.HtmlElements::Options( $optMethod, $filters['method'] ).'</select>
			<label for="input_time">'.$w->labelTime.'</label>
			<select name="time" id="input_time" class="span12">'.HtmlElements::Options( $optTime, $filters['time'] ).'</select>
			<label for="input_ip">'.$w->labelIp.'</label>
			<input type="text" name="ip" id="input_ip" class="span12" value="'.V::escape( $filters['ip'] ).'"/>'.$session.'
			<label for="input_from">'.$w->labelFrom.'</label>
			<input type="datetime-local" name="from" id="input_from" class="span12" value="'.V::escape( $filters['from'] ).'"/>
			<label for="input_until">'.$w->labelUntil.'</label>
			<input type="datetime-local" name="until" id="input_until" class="span12" value="'.V::escape( $filters['until'] ).'"/>
			<label for="input_limit">'.$w->labelLimit.'</label>
			<select name="limit" id="input_limit" class="span12">'.HtmlElements::Options( $optLimit, $limit ).'</select>
			<div class="buttonbar">
				<button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> '.$w->buttonFilter.'</button>
				<a href="./admin/log/request/filter/1" class="btn btn-small">'.$w->buttonReset.'</a>
			</div>
		</form>
	</div>
</div>';
