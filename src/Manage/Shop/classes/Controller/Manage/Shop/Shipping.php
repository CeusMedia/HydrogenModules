<?php

class Controller_Manage_Shop_Shipping extends Controller_Manage_Shop
{
	protected const PRICE_MAX		= 9999.99;

	/** @var		Model_Shop_Shipping_Grade		$modelGrade */
	protected Model_Shop_Shipping_Grade $modelGrade;

	/** @var		Model_Shop_Shipping_Zone		$modelZone */
	protected Model_Shop_Shipping_Zone $modelZone;

	/** @var		Model_Shop_Shipping_Price		$modelPrice */
	protected Model_Shop_Shipping_Price $modelPrice;

	/** @var		Model_Shop_Shipping_Country		$modelCountry */
	protected Model_Shop_Shipping_Country $modelCountry;

	public function index(): void
	{
		$zones			= $this->modelZone->getAll( [], ['fallback' => 'ASC', 'zoneId' => 'ASC'] );
		foreach( $zones as $zone )
			$zone->countries	= $this->modelCountry->getAllByIndex( 'zoneId', $zone->zoneId, [], [], ['countryCode'] );

		$this->addData( 'zones', $zones );
		$this->addData( 'grades', $this->modelGrade->getAll( [], ['fallback' => 'ASC', 'weight' => 'ASC'] ) );
		$this->addData( 'priceMatrix', $this->getPriceMatrix() );
		$this->addData( 'zoneCountries', $this->modelCountry->getAll( [], [], [], ['countryCode'] ) );
		$this->addData( 'countryMap', $this->getWords( 'countries', 'address' ) );
	}

	public function addGrade(): void
	{
		$this->checkPost();
		$words		= (object) $this->getWords( 'msg' );
		$title		= $this->getTitleFromRequest();
		$fallback	= (bool) $this->request->get( 'fallback' );
		$weight		= $this->request->get( 'weight' );
		$weight		= is_string( $weight ) && ctype_digit( trim( $weight ) ) ? (int) $weight : 0;
		$prices		= $this->getPricesFromRequest();
		$errors		= [];
		if( '' === $title )
			$errors[]	= $words->errorTitle;
		if( $fallback && $this->modelGrade->count( ['fallback' => 1] ) )
			$errors[]	= $words->errorGradeFallback;
		if( !$fallback && ( $weight < 1 || $weight > 4294967295 ) )
			$errors[]	= $words->errorWeight;
		else if( !$fallback && $this->modelGrade->count( ['fallback' => 0, 'weight' => $weight] ) )
			$errors[]	= $words->errorWeightExists;
		if( NULL === $prices )
			$errors[]	= $words->errorPrice;
		$this->restartOnErrors( $errors );

		$gradeId	= $this->modelGrade->add( [
			'title'		=> $title,
			'weight'	=> $fallback ? 0 : $weight,
			'fallback'	=> (int) $fallback,
		] );
		foreach( $this->modelZone->getAll() as $zone )
			$this->setPrice( $zone->zoneId, $gradeId, $prices[$zone->zoneId] ?? .0 );
		$this->messenger->noteSuccess( $words->successGradeAdded, $this->escape( $title ) );
		$this->restart( NULL, TRUE );
	}

	public function addZone(): void
	{
		$this->checkPost();
		$words		= (object) $this->getWords( 'msg' );
		$title		= $this->getTitleFromRequest();
		$fallback	= (bool) $this->request->get( 'fallback' );
		$prices		= $this->getPricesFromRequest();
		$used		= $this->modelCountry->getAll( [], [], [], ['countryCode'] );
		$available	= array_diff( array_keys( $this->getWords( 'countries', 'address' ) ), $used );
		$countries	= array_filter( (array) $this->request->get( 'country' ), 'is_string' );
		$countries	= array_intersect( $available, $countries );
		$errors		= [];
		if( '' === $title )
			$errors[]	= $words->errorTitle;
		if( $fallback && $this->modelZone->count( ['fallback' => 1] ) )
			$errors[]	= $words->errorZoneFallback;
		if( !$fallback && [] === $countries )
			$errors[]	= $words->errorCountries;
		if( NULL === $prices )
			$errors[]	= $words->errorPrice;
		$this->restartOnErrors( $errors );

		$zoneId	= $this->modelZone->add( ['title' => $title, 'fallback' => (int) $fallback] );
		if( !$fallback )
			foreach( $countries as $countryCode )
				$this->modelCountry->add( ['zoneId' => $zoneId, 'countryCode' => $countryCode] );
		foreach( $this->modelGrade->getAll() as $grade )
			$this->setPrice( $zoneId, $grade->gradeId, $prices[$grade->gradeId] ?? .0 );
		$this->messenger->noteSuccess( $words->successZoneAdded, $this->escape( $title ) );
		$this->restart( NULL, TRUE );
	}

	public function setPrices(): void
	{
		$this->checkPost();
		$words	= (object) $this->getWords( 'msg' );
		$input	= (array) $this->request->get( 'price' );
		$matrix	= $this->getPriceMatrix();
		$grades	= $this->modelGrade->getAll();
		$prices	= [];
		foreach( $this->modelZone->getAll() as $zone ){
			foreach( $grades as $grade ){
				$value	= $input[$zone->zoneId][$grade->gradeId] ?? NULL;
				if( NULL === $value )
					continue;
				$price	= $this->parsePrice( $value );
				if( NULL === $price )
					$this->restartOnErrors( [$words->errorPrice] );
				if( !isset( $matrix[$zone->zoneId][$grade->gradeId] ) || (float) $matrix[$zone->zoneId][$grade->gradeId] !== $price )
					$prices[]	= [$zone->zoneId, $grade->gradeId, $price];
			}
		}
		foreach( $prices as $price )
			$this->setPrice( ...$price );
		$this->messenger->noteSuccess( $words->successPrices );
		$this->restart( NULL, TRUE );
	}

	public function removeGrade( string $gradeId ): void
	{
		$this->checkPost();
		$words	= (object) $this->getWords( 'msg' );
		$grade	= ctype_digit( $gradeId ) ? $this->modelGrade->get( $gradeId ) : NULL;
		if( !$grade )
			$this->restartOnErrors( [$words->errorGradeInvalid] );
		$this->modelPrice->removeByIndex( 'gradeId', $gradeId );
		$this->modelGrade->remove( $gradeId );
		$this->messenger->noteSuccess( $words->successGradeRemoved, $this->escape( $grade->title ) );
		$this->restart( NULL, TRUE );
	}

	public function removeZone( string $zoneId ): void
	{
		$this->checkPost();
		$words	= (object) $this->getWords( 'msg' );
		$zone	= ctype_digit( $zoneId ) ? $this->modelZone->get( $zoneId ) : NULL;
		if( !$zone )
			$this->restartOnErrors( [$words->errorZoneInvalid] );
		$this->modelPrice->removeByIndex( 'zoneId', $zoneId );
		$this->modelCountry->removeByIndex( 'zoneId', $zoneId );
		$this->modelZone->remove( $zoneId );
		$this->messenger->noteSuccess( $words->successZoneRemoved, $this->escape( $zone->title ) );
		$this->restart( NULL, TRUE );
	}

	protected function __onInit(): void
	{
		parent::__onInit();
		if( !$this->env->getModules()->has( 'Resource_Shop_Shipping' ) ){
			$this->messenger->noteError( $this->getWords( 'msg' )['errorModuleMissing'] );
			$this->restart( 'manage/shop' );
		}
		$this->modelGrade	= new Model_Shop_Shipping_Grade( $this->env );
		$this->modelZone	= new Model_Shop_Shipping_Zone( $this->env );
		$this->modelPrice	= new Model_Shop_Shipping_Price( $this->env );
		$this->modelCountry	= new Model_Shop_Shipping_Country( $this->env );
	}

	protected function escape( string $text ): string
	{
		return htmlentities( $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 *	@return		array<int|string,array<int|string,float|string>>		Map of zone IDs, grade IDs and prices
	 */
	protected function getPriceMatrix(): array
	{
		$matrix	= [];
		foreach( $this->modelPrice->getAll() as $price )
			$matrix[$price->zoneId][$price->gradeId]	= $price->price;
		return $matrix;
	}

	/**
	 *	Returns prices of new zone or grade.
	 *	@return		array<int|string,float>|NULL		NULL if at least one price is invalid
	 */
	protected function getPricesFromRequest(): ?array
	{
		$prices	= array_map( [$this, 'parsePrice'], (array) $this->request->get( 'price' ) );
		return in_array( NULL, $prices, TRUE ) ? NULL : $prices;
	}

	protected function getTitleFromRequest(): string
	{
		$title	= $this->request->get( 'title' );
		return is_string( $title ) ? mb_substr( trim( strip_tags( $title ) ), 0, 100, 'UTF-8' ) : '';
	}

	/**
	 *	Reads price having comma or point as decimal separator. Empty input means no costs.
	 *	@param		mixed		$value
	 *	@return		float|NULL				NULL if invalid
	 */
	protected function parsePrice( mixed $value ): ?float
	{
		if( !is_string( $value ) )
			return NULL;
		$value	= str_replace( ',', '.', trim( $value ) );
		if( '' === $value )
			return .0;
		if( 1 !== preg_match( '/^[0-9]*\.?[0-9]+$/', $value ) || (float) $value > self::PRICE_MAX )
			return NULL;
		return round( (float) $value, 2 );
	}

	protected function restartOnErrors( array $errors ): void
	{
		foreach( $errors as $error )
			$this->messenger->noteError( $error );
		if( [] !== $errors )
			$this->restart( NULL, TRUE );
	}

	protected function setPrice( int|string $zoneId, int|string $gradeId, float $price ): void
	{
		$indices	= ['zoneId' => $zoneId, 'gradeId' => $gradeId];
		if( $this->modelPrice->getByIndices( $indices ) )
			$this->modelPrice->editByIndices( $indices, ['price' => $price] );
		else
			$this->modelPrice->add( $indices + ['price' => $price] );
	}
}
