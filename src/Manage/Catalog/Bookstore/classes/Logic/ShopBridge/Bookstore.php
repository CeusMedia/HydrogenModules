<?php

use CeusMedia\Common\ADT\Collection\Dictionary;

class Logic_ShopBridge_Bookstore extends Logic_ShopBridge_Abstract
{
	/**	@var	Logic_Frontend				$frontend */
	protected Logic_Frontend $frontend;

	/**	@var	Logic_Catalog_BookstoreManager		$logic		Bookstore logic instance */
	protected Logic_Catalog_BookstoreManager $logic;

	/**	@var	Dictionary					$moduleConfig */
	protected Dictionary $moduleConfig;

	public array $cache		= [];
	public string $path		= "catalog/bookstore/article/%articleId%";
	public float $taxPercent;
	public float $taxIncluded;

	/**
	 *	Change stock quantity of article.
	 *	No need to do anything here, since digital images are sold by right, not be quantity.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@param		integer			$change			Negative value on paid order, positive value on restock.
	 *	@return		integer							Article quantity in stock after change
	 *	@throws		InvalidArgumentException		if not found
	 */
	public function changeQuantity( int|string $articleId, int $change ): int
	{
		return 1;
	}

	/**
	 *	Checks existence of article and returns data object if found.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@return		object|FALSE	Bridged article data object if found
	 *	@throws		InvalidArgumentException	if not found
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function check( int|string $articleId, bool $strict = TRUE ): object|FALSE
	{
		if( isset( $this->cache[$articleId] ) )
			return $this->cache[$articleId];
		if( !$strict && !$this->logic->checkArticleId( $articleId ) )
			return FALSE;
		$article	= $this->logic->getArticle( $articleId );
		if( $article ){
			$this->cache[$articleId]	= $article;
			return $article;
		}
		if( !$strict )
			return FALSE;
		throw new InvalidArgumentException( 'Invalid article ID: '.$articleId );
	}

	/**
	 *	Returns complete information set of article available via shop bridge.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@param		integer			$quantity		Amount of articles
	 *	@return		Entity_Shop_Bridge_Article
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 *	@throws		ReflectionException
	 */
	public function get( int|string $articleId, int $quantity = 1 ): object
	{
		$entity	= new Entity_Shop_Bridge_Article( [
			'id'			=> $articleId,
			'link'			=> $this->getLink( $articleId ),
			'title'			=> $this->getTitle( $articleId ),
			'description'	=> $this->getDescription( $articleId ),
			'bridge'		=> $this->getBridgeClass(),
			'bridgeId'		=> $this->getBridgeId(),
		] );
		$entity->picture->relative	= $this->getPicture( $articleId );
		$entity->picture->absolute	= $this->getPicture( $articleId, TRUE );
		$entity->price->one			= $this->getPrice( $articleId );
		$entity->price->all			= $this->getPrice( $articleId, $quantity );
		$entity->tax->rate			= $this->taxPercent;
		$entity->tax->one			= $this->getTax( $articleId );
		$entity->tax->all			= $this->getTax( $articleId, $quantity );
		$entity->weight->one		= $this->getWeight( $articleId );
		$entity->weight->all		= $this->getWeight( $articleId, $quantity );

		return $entity;
	}

	public function getAll( array $conditions = [], array $orders = [], array $limits = [] ): array
	{
		return $this->logic->getArticles( $conditions, $orders, $limits );
	}

	/**
	 *	Returns short description of article.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@return		string
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getDescription( int|string $articleId ): string
	{
		$article	= $this->check( $articleId );
		$words		= $this->env->getLanguage()->getWords( 'catalog' );
		$label		= $words['article'][$article->series ? 'issn' : 'isbn'];
		return $label.': '.$article->isn;
	}

	/**
	 *	Returns link to article description.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@return		string
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getLink( int|string $articleId ): string
	{
		return $this->logic->getArticleUri( $articleId );
	}

	/**
	 *	Returns URL of article picture, if existing.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@param		boolean			$absolute
	 *	@return		string
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getPicture( int|string $articleId, bool $absolute = FALSE ): string
	{
		$uri		= $this->env->getConfig()->get( 'path.images' )."bookstore/no_picture.png";
		$article	= $this->check( $articleId );
		if( $article->cover ){
			$pathCovers	= $this->frontend->getPath( 'contents' ).$this->moduleConfig->get( 'path.covers' );
			$id			= str_pad( $article->articleId, 5, 0, STR_PAD_LEFT );
			$uri		= $pathCovers.$id."__".$article->cover;
		}
		return $absolute ? str_replace( '/./', '/', $this->env->url.$uri ) : $uri;
	}

	/**
	 *	Returns price of article (one or many).
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@param		integer			$amount			Amount to articles to get price for
	 *	@return		float
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getPrice( int|string $articleId, int $amount = 1 ): float
	{
		$amount		= abs( $amount );
		return (float) $this->check( $articleId )->price * $amount;
	}

	/**
	 *	Returns tax of article (one or many).
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@param		integer			$amount			Amount to articles to get tax for
	 *	@return		float
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getTax( int|string $articleId, int $amount = 1 ): float
	{
		$amount		= abs( $amount );														//  sanitize amount
		$price		= $this->check( $articleId )->price;									//  get price of article
		$factor		= $this->taxPercent / 100;												//  calculate tax factor on top of price
		if( $this->taxIncluded )															//  tax is already included in price
			$factor	= $this->taxPercent / ( 100 + $this->taxPercent );						//  calculate tax factor within price
		return $price * $factor * $amount ;													//  calculate tax amount
	}

	/**
	 *	Returns title of article.
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@return		string
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getTitle( int|string $articleId ): string
	{
		return $this->check( $articleId )->title;
	}

	/**
	 *	Returns weight of article (one or many).
	 *	@access		public
	 *	@param		int|string		$articleId		ID of article
	 *	@param		integer			$amount			Amount to articles to get weight for
	 *	@return		float
	 *	@throws		\Psr\SimpleCache\InvalidArgumentException
	 */
	public function getWeight( int|string $articleId, int $amount = 1 ): float
	{
		return (float) $this->check( $articleId )->weight * $amount;
	}

	/**
	 *	@return		void
	 */
	protected function __onInit(): void
	{
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->logic		= new Logic_Catalog_BookstoreManager( $this->env );
		$this->frontend		= Logic_Frontend::getInstance( $this->env );
		$this->moduleConfig	= $this->env->getConfig()->getAll( 'module.manage_catalog_bookstore.', TRUE );
		$this->taxPercent	= (float) $this->env->getConfig()->get( 'module.resource_shop.tax.percent' );
		$this->taxIncluded	= (float) $this->env->getConfig()->get( 'module.resource_shop.tax.included' );
	}
}
