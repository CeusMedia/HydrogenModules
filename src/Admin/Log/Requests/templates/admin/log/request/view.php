<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Environment\Web as WebEnvironment;
use View_Admin_Log_Request as V;

/** @var WebEnvironment $env */
/** @var array<string,array<string,string>> $words */
/** @var Entity_Log_Request $entry */
/** @var string $url */
/** @var array $parameters */
/** @var array $sessionData */
/** @var array $cookies */
/** @var string[] $headers */
/** @var string $body */
/** @var string $content */
/** @var ?string $user */
/** @var int $page */
/** @var bool $canList */

$w		= (object) $words['view'];
$date	= new DateTime( $entry->timestamp );

$getFilterLink	= static fn( string $label, array $filters ) => $canList
	? '<a href="'.V::escape( './admin/log/request/filter?'.http_build_query( $filters ) ).'">'.$label.'</a>'
	: $label;

/*  --  FACTS  --  */
$code	= (int) $entry->responseCode;
$facts	= [
	$w->labelUrl		=> '<span class="log-request-break">'.V::escape( $url ?: '–' ).'</span>',
	$w->labelMethod		=> V::escape( $entry->method ),
	$w->labelStatus		=> V::renderStatus( $code, $words['status']['s0'] ).' '.V::escape( $code ? V::getStatusText( $code ) : $words['status']['s0'] ),
	$w->labelTime		=> V::formatTime( $entry->responseTime, $words ),
	$w->labelType		=> V::escape( $entry->responseType ?: '–' ),
	$w->labelDate		=> $date->format( $words['format']['date'].' H:i:s' ),
];
if( $entry->ip )
	$facts[$w->labelIp]		= $getFilterLink( V::escape( $entry->ip ), ['ip' => $entry->ip] );
if( $user )
	$facts[$w->labelUser]	= V::escape( $user );
if( $entry->sessionId )																				//  only hashed IDs can be shown, older entries could have a usable one
	$facts[$w->labelSession]	= 1 === preg_match( '/^[0-9a-f]{64}$/', $entry->sessionId )
		? $getFilterLink( '<code>'.substr( $entry->sessionId, 0, 12 ).'…</code>', ['sessionId' => $entry->sessionId] )
		: '***';
$factList	= '';
foreach( $facts as $label => $value )
	$factList	.= '<dt>'.$label.'</dt><dd>'.$value.'</dd>';

/*  --  DATA  --  */
$renderTable	= static function( array $data ): string{
	$rows	= '';
	foreach( $data as $key => $value ){
		if( !is_scalar( $value ) && NULL !== $value )
			$value	= json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE );
		else if( is_bool( $value ) )
			$value	= $value ? 'true' : 'false';
		$rows	.= '<tr><th scope="row">'.V::escape( $key ).'</th><td><span class="log-request-pre">'.V::escape( $value ).'</span></td></tr>';
	}
	return '<table class="table table-condensed log-request-data"><colgroup><col width="30%"/><col/></colgroup><tbody>'.$rows.'</tbody></table>';
};
$headerMap	= [];
foreach( $headers as $header ){
	[$name, $value]	= array_pad( explode( ':', $header, 2 ), 2, '' );
	$headerMap[$name]	= isset( $headerMap[$name] ) ? $headerMap[$name].PHP_EOL.trim( $value ) : trim( $value );
}
$sections	= '';
foreach( [
	$w->headingParameters	=> $parameters,
	$w->headingHeaders		=> $headerMap,
	$w->headingCookies		=> $cookies,
	$w->headingSession		=> $sessionData,
] as $heading => $data )
	if( [] !== $data )
		$sections	.= '<div class="content-panel"><h3>'.$heading.'</h3><div class="content-panel-inner">'.$renderTable( $data ).'</div></div>';

$maxLength		= 100_000;
$renderText		= static function( string $text ) use ( $w, $words, $maxLength ): string{
	$note	= strlen( $text ) > $maxLength ? '<p class="muted">'.sprintf( $w->noteCut, V::formatNumber( $maxLength / 1000, $words ), V::formatNumber( strlen( $text ) / 1000, $words ) ).'</p>' : '';
	return $note.'<pre class="log-request-content">'.V::escape( substr( $text, 0, $maxLength ) ).'</pre>';
};
if( '' !== $body )
	$sections	.= '<div class="content-panel"><h3>'.$w->headingBody.'</h3><div class="content-panel-inner">'.$renderText( $body ).'</div></div>';
if( '' !== $content )
	$sections	.= '
<div class="content-panel">
	<h3>'.$w->headingContent.'</h3>
	<div class="content-panel-inner">
		<details>
			<summary>'.sprintf( $w->labelContent, V::formatNumber( strlen( $content ) / 1000, $words, 1 ) ).'</summary>
			'.$renderText( $content ).'
		</details>
	</div>
</div>';

$buttonList	= $canList ? '<a href="./admin/log/request/list'.( $page ? '/'.$page : '' ).'" class="btn btn-small"><i class="fa fa-arrow-left"></i> '.$w->buttonList.'</a>' : '';

return V::renderTabs( $env, $words, '/list' ).'
<div class="row-fluid">
	<div class="span5">
		<div class="content-panel">
			<h3>'.$w->heading.' #'.(int) $entry->requestId.'</h3>
			<div class="content-panel-inner">
				<dl class="log-request-facts">'.$factList.'</dl>
				<div class="buttonbar">'.$buttonList.'</div>
			</div>
		</div>
	</div>
	<div class="span7">'.$sections.'</div>
</div>';
