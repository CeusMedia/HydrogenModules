<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Entity;

class Entity_File extends Entity
{
	public int $fileId			= 0;
	public int $creatorId		= 0;
	public ?string $moduleId	= NULL;
	public string $hash;
	public string $mimeType;
	public int $fileSize		= 0;
	public string $filePath;
	public string $fileName;
	public int $createdAt;
	public int $modifiedAt		= 0;
	public int $viewedAt		= 0;
	public int $viewCount		= 0;

	public ?string $realPath	= NULL;

	public ?string $content		= NULL;

	public static function fromArray( array $data ): static
	{
		$className	= static::class;
		$instance	= new $className();
		foreach( $data as $key => $value )
			if( property_exists( $instance, $key ) )
				$instance->{$key} = $value;
		return $instance;
	}

	/**
	 *	Sets creation time of new files, if not given.
	 *	Must not be done by constructor, since PDO calls it after having set the values of a stored file.
	 *	@param		array		$array
	 *	@return		array
	 */
	protected static function presetDynamicValues( array $array ): array
	{
		$array['createdAt']	= $array['createdAt'] ?? time();
		return $array;
	}
}
