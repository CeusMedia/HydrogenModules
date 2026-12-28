<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Entity;

class Entity_Image_Slide extends Entity
{
	public int|string $sliderSlideId	= 0;
	public int|string $sliderId			= 0;
	public int $status					= Model_Image_Slide::STATUS_HIDDEN;
	public string $source;
	public ?string $title				= NULL;
	public ?string $content				= NULL;
	public ?string $link				= NULL;
	public int $rank					= 0;
	public int $timestamp;

	/**
	 *	Sets timestamp of new slides, if not given.
	 *	Must not be done by constructor, since PDO calls it after having set the values of a stored slide.
	 *	@param		array		$array
	 *	@return		array
	 */
	protected static function presetDynamicValues( array $array ): array
	{
		$array['timestamp']	= $array['timestamp'] ?? time();
		return $array;
	}
}
