<?php
declare(strict_types=1);

use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\HydrogenFramework\Environment\Resource\Module\Definition as ModuleDefinition;

class Job_Server_Log_Request extends Job_Abstract
{
	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 *	@throws		DateInvalidOperationException
	 *	@todo		implement export and removal
	 */
	public function archive(): void
	{
		$module	= $this->env->getModules()->get( 'Server_Log_Request' );
		if( !$module->config['active']->value )
			return;

		$age		= new DateInterval( $this->parameters->get( '--age', 'P1M' ) );
		$logic		= Logic_Server_Log_Request::getInstance( $this->env );
		$count		= $logic->countRequestsInInterval( NULL, $age );
		$this->out( 'Found '.$count.' entries for archive.' );
		// @todo implement export and removal
	}

	/**
	 *	Removes old logged requests from database.
	 *
	 *	Parameters:
	 *		--age=PERIOD
	 *			- minimum age of entries to remove
	 *			- example: 1Y (1 year), 2M (2 months), 3D (3 days), 4h (4 hours)
	 *			- optional, default: module configuration "retention"
	 *
	 *	Supports dry mode.
	 *	Nothing will be removed if no period is given and configured.
	 *
	 *	@return		void
	 *	@throws		ReflectionException
	 *	@throws		DateInvalidOperationException
	 *	@throws		DateMalformedIntervalStringException
	 */
	public function clean(): void
	{
		$logic	= Logic_Server_Log_Request::getInstance( $this->env );
		$age	= trim( (string) $this->parameters->get( '--age', $logic->getConfigValue( 'retention' ) ) );
		if( '' === $age ){
			$this->out( 'No retention period configured, nothing removed.' );
			return;
		}
		$period	= $this->getPeriod( $age );
		if( NULL === $period ){
			$this->out( 'Invalid period "'.$age.'", nothing removed. Examples: 1Y, 2M, 3D, 4h' );
			return;
		}
		$threshold	= ( new DateTime() )->sub( new DateInterval( $period ) );
		if( $this->dryMode ){
			$count	= $logic->countRequestsInInterval( NULL, $threshold );
			$this->out( 'DRY RUN - would remove '.$count.' logged requests.' );
			return;
		}
		$count	= $logic->removeOlderThan( $threshold );
		$this->out( 'Removed '.$count.' logged requests.' );
	}

	/**
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function import(): void
	{
		/** @var ModuleDefinition $module */
		$module	= $this->env->getModules()->get( 'Server_Log_Request' );
		if( !$module->config['active']->value )
			return;
		if( 'file' !== $module->config['saveTo']->value )
			return;
		$count	= Logic_Server_Log_Request::getInstance( $this->env )->importFromFileToDatabase();
		$this->out( 'Imported '.$count.' log entries.' );
	}
}
