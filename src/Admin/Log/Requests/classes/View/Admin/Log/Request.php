<?php
declare(strict_types=1);

use CeusMedia\Common\Net\HTTP\Status as HttpStatus;
use CeusMedia\HydrogenFramework\Environment;
use CeusMedia\HydrogenFramework\View;

class View_Admin_Log_Request extends View
{
	public function index(): void
	{
		$this->env->getPage()->js->addScriptOnReady( 'ModuleAdminLogRequests.init();' );
	}

	public function list(): void
	{
	}

	public function view(): void
	{
	}

	public static function escape( int|string|float|NULL $value ): string
	{
		return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}

	/**
	 *	Returns name of HTTP status code.
	 */
	public static function getStatusText( int $code ): string
	{
		try{
			return HttpStatus::getText( $code );
		}
		catch( Throwable ){
			return '';
		}
	}

	public static function renderStatus( int|string|NULL $code, string $labelNone ): string
	{
		$code	= (int) $code;
		if( 0 === $code )
			return '<span class="log-request-status log-request-s0" title="'.self::escape( $labelNone ).'">&ndash;</span>';
		$class	= intdiv( $code, 100 );
		return '<span class="log-request-status log-request-s'.( $class >= 2 && $class <= 5 ? $class : 0 ).'" title="'.self::escape( self::getStatusText( $code ) ).'">'.$code.'</span>';
	}

	/**
	 *	Returns duration in milliseconds or seconds.
	 */
	public static function formatTime( float|int|string|NULL $milliseconds, array $words ): string
	{
		if( NULL === $milliseconds )
			return '&ndash;';
		$value	= (float) $milliseconds;
		if( $value >= 1000 )
			return self::formatNumber( $value / 1000, $words, 1 ).'&nbsp;s';
		return self::formatNumber( $value, $words ).'&nbsp;ms';
	}

	public static function formatNumber( float|int $value, array $words, int $decimals = 0 ): string
	{
		return number_format( $value, $decimals, $words['format']['decimal'], $words['format']['thousands'] );
	}

	public static function renderTabs( Environment $env, array $words, string $current ): string
	{
		$tabs	= new View_Helper_Navigation_Bootstrap_Tabs( $env, './admin/log/request' );
		$acl	= $env->getAcl();
		if( $acl->has( 'admin/log/request', 'index' ) )
			$tabs->registerTab( '', $words['tabs']['dashboard'], 1 );
		if( $acl->has( 'admin/log/request', 'list' ) )
			$tabs->registerTab( '/list', $words['tabs']['list'], 2 );
		return $tabs->renderTabs( $current );
	}

	/**
	 *	@return		void
	 */
	protected function __onInit(): void
	{
		$this->env->getPage()->addCommonStyle( 'module.admin.log.requests.css' );
		$this->env->getPage()->js->addModuleFile( 'module.admin.log.requests.js' );
	}
}
