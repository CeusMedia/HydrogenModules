<?php
declare(strict_types=1);

use CeusMedia\Common\Alg\ID;
use CeusMedia\HydrogenFramework\Entity;

class Entity_Share extends Entity
{
	public int $shareId				= 0;
	public int $status				= Model_Share::STATUS_INACTIVE;
	public int $access				= Model_Share::ACCESS_PUBLIC;
	public int $validity			= 0;
	public string $moduleId			= '';
	public int|string $relationId	= 0;
	public string $path;
	public string $uuid;
	public int $createdAt;
	public int $accessedAt;

	public ?Entity_File $qr			= NULL;

	/**
	 *	Sets UUID and creation time of new shares, if not given.
	 *	Must not be done by constructor, since PDO calls it after having set the values of a stored share.
	 *	@param		array		$array
	 *	@return		array
	 */
	protected static function presetDynamicValues( array $array ): array
	{
		$array['uuid']		= $array['uuid'] ?? ID::uuid();
		$array['createdAt']	= $array['createdAt'] ?? time();
		return $array;
	}
}
