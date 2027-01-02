<?php
declare(strict_types=1);

/**
 *	Sums up logged requests by hour, to keep numbers after logged requests have been removed.
 */
class Job_Admin_Log_Request extends Job_Abstract
{
	/**
	 *	Update hourly statistics. Run this at least once within the retention period of logged requests.
	 *	@access		public
	 *	@return		void
	 *	@throws		ReflectionException
	 */
	public function aggregate(): void
	{
		if( $this->dryMode ){
			$this->out( 'DRY RUN - nothing done.' );
			return;
		}
		$logic	= new Logic_Admin_Log_Request( $this->env );
		$logic->aggregate();
		$removed	= $logic->removeOldStatistics();
		$this->out( 'Updated request statistics, removed '.$removed.' outdated entries.' );
	}
}
