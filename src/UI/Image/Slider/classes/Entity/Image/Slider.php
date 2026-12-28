<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Entity;

class Entity_Image_Slider extends Entity
{
	public int|string $sliderId			= 0;
	public int|string $creatorId		= 0;
	public int $status					= Model_Image_Slider::STATUS_HIDDEN;
	public string $title;
	public int $width;
	public int $height;
	public string $path;
	public int $durationShow;
	public int $durationSlide;
	public string $animation;
	public string $easing				= 'linear';
	public bool $randomOrder			= FALSE;
	public bool $showButtons			= FALSE;
	public bool $showDots				= FALSE;
	public bool $showTitle				= FALSE;
	public bool $scaleToFit				= FALSE;
	public int $views					= 0;
	public int $createdAt;
	public ?int $modifiedAt				= NULL;

	public array $slides				= [];

	/**
	 *	Sets creation time of new sliders, if not given.
	 *	Must not be done by constructor, since PDO calls it after having set the values of a stored slider.
	 *	@param		array		$array
	 *	@return		array
	 */
	protected static function presetDynamicValues( array $array ): array
	{
		$array['createdAt']	= $array['createdAt'] ?? time();
		return $array;
	}
}
