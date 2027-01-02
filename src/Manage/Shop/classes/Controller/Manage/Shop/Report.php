<?php

class Controller_Manage_Shop_Report extends Controller_Manage_Shop
{
	public function index(): void
	{
		$this->addData( 'years', $this->logicShop->getOrderSumsByYear() );
		$this->addData( 'factor', $this->getProjectionFactor() );
	}

	/**
	 *	Returns factor to project sums of current year to the whole year.
	 *	@return		float|NULL		NULL within first month, since there is not enough data
	 */
	protected function getProjectionFactor(): ?float
	{
		$day	= (int) date( 'z' ) + 1;															//  day of year starts with 0
		return $day > 31 ? ( date( 'L' ) ? 366 : 365 ) / $day : NULL;
	}
}
