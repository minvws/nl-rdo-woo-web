<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Shared\Service\Security\Authorization\AuthorizationMatrix;

readonly class AssignableRoles
{
    public function __construct(
        private AuthorizationMatrix $authorizationMatrix,
    ) {
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = [];
        foreach (Role::cases() as $role) {
            if ($this->authorizationMatrix->isAuthorized($role->assignPrefix(), 'assign')) {
                $roles[] = $role->value;
            }
        }

        return $roles;
    }
}
