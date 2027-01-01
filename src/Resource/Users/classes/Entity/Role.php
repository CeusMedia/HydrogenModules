<?php
declare(strict_types=1);

use CeusMedia\HydrogenFramework\Entity;

class Entity_Role extends Entity
{
	public int|string $roleId;
	public int $access				= Model_Role::ACCESS_NONE;
	public int $register			= Model_Role::REGISTER_DENIED;
	public string $title;
	public ?string $description		= NULL;
	public int|string $createdAt;
	public int|string|NULL $modifiedAt	= NULL;

	/** @var Entity_User[] $users */
	public array $users				= [];
	/** @var object[] $rights */
	public array $rights			= [];
	public int $nrUsers				= 0;
	public int $nrRights			= 0;
}
