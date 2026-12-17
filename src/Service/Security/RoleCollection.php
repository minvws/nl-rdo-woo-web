<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use function array_any;
use function array_values;

final readonly class RoleCollection
{
    /**
     * @var list<Role>
     */
    private array $roles;

    public function __construct(Role ...$roles)
    {
        $this->roles = array_values($roles);
    }

    /**
     * @return list<Role>
     */
    public function toArray(): array
    {
        return $this->roles;
    }

    public function hasOrganisationRole(): bool
    {
        return array_any($this->roles, static fn ($role) => $role->isOrganisationRole());
    }

    public function hasSitewideRole(): bool
    {
        return array_any($this->roles, static fn ($role) => $role->isSitewideRole());
    }
}
