<?php

use CeusMedia\Common\Net\HTTP\Status as HttpStatus;
use CeusMedia\Common\UI\HTML\Elements as HtmlElements;
use CeusMedia\HydrogenFramework\View;

class View_Admin_Route extends View
{
	/**
	 *	Returns map of selectable HTTP status codes, including the current one.
	 *	@param		int|NULL	$current		Current status code of route, NULL if new
	 *	@return		array<int,string>
	 */
	public static function getCodeOptions( ?int $current = NULL ): array
	{
		$codes	= Logic_Admin_Route::CODES;
		if( NULL !== $current && !in_array( $current, $codes, TRUE ) )
			array_unshift( $codes, $current );
		$list	= [];
		foreach( $codes as $code )
			$list[$code]	= 0 === $code ? '-' : trim( $code.' '.self::getCodeText( $code ) );
		return $list;
	}

	/**
	 *	Returns text of HTTP status code or empty string if code is unknown.
	 *	@param		int		$code
	 *	@return		string
	 */
	public static function getCodeText( int $code ): string
	{
		return HttpStatus::isCode( $code ) ? HttpStatus::getText( $code ) : '';
	}

	public static function escape( string $text ): string
	{
		return htmlentities( $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 *	Renders number of hits and date of last one.
	 *	@param		object		$hits
	 *	@param		array		$words
	 *	@return		string
	 */
	public static function renderHits( object $hits, array $words ): string
	{
		if( 0 === $hits->hits )
			return '<span class="muted">0</span>';
		$w		= (object) $words['hits'];
		$title	= sprintf( $w->title, date( $w->formatTime, $hits->firstHitAt ), date( $w->formatTime, $hits->lastHitAt ) );
		return '<span title="'.self::escape( $title ).'">'.number_format( $hits->hits, 0, $w->decimalPoint, $w->thousandsSeparator )
			.' <small class="muted">'.date( $w->formatDate, $hits->lastHitAt ).'</small></span>';
	}

	/**
	 *	Renders form fields for HTTP methods and AJAX.
	 *	@param		Entity_Route	$route
	 *	@param		array		$words
	 *	@return		string
	 */
	public static function renderRequestFields( Entity_Route $route, array $words ): string
	{
		$w			= (object) $words['request'];
		$current	= $route->getMethods();
		$list		= [];
		foreach( array_unique( array_merge( Logic_Admin_Route::METHODS, $current ) ) as $method ){
			$checked	= in_array( $method, $current, TRUE ) ? ' checked="checked"' : '';
			$method		= self::escape( $method );
			$list[]		= '<label class="checkbox inline"><input type="checkbox" name="methods[]" value="'.$method.'"'.$checked.'/> '.$method.'</label>';
		}
		return '
			<div class="row-fluid">
				<div class="span3">
					<label for="input_ajax">'.$w->labelAjax.'</label>
					<select name="ajax" id="input_ajax" class="span12">'.HtmlElements::Options( $words['ajax'], $route->ajax ).'</select>
				</div>
				<div class="span9">
					<label>'.$w->labelMethods.' <small class="muted">'.$w->hintMethods.'</small></label>
					'.join( ' ', $list ).'
				</div>
			</div>';
	}

	public function add(): void
	{
	}

	public function edit(): void
	{
	}

	public function index(): void
	{
	}

	public function migrate(): void
	{
	}
}
