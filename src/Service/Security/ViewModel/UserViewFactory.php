<?php

declare(strict_types=1);

namespace Shared\Service\Security\ViewModel;

use Shared\Service\Security\LoginActivity\LoginActivity;
use Shared\Service\Security\Role;
use Shared\Service\Security\User as UserEntity;
use Symfony\Contracts\Translation\TranslatorInterface;

readonly class UserViewFactory
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function make(UserEntity $user): User
    {
        $organisationRoles = [];
        $sitewideRoles = [];

        foreach ($user->getRoles() as $roleValue) {
            $role = Role::from($roleValue);
            $label = $this->translator->trans($role->descriptionTranslationKey());

            if ($role->isSitewideRole()) {
                $sitewideRoles[] = $label;
            } else {
                $organisationRoles[] = $label;
            }
        }

        $lastLogin = $user->getLoginActivities()->last();

        return new User(
            id: $user->getId(),
            name: $user->getName(),
            email: $user->getEmail(),
            organisationName: $user->hasOrganisationRole() ? $user->getOrganisation()->getName() : null,
            organisationRoles: $organisationRoles,
            sitewideRoles: $sitewideRoles,
            isEnabled: $user->isEnabled(),
            lastLoginAt: $lastLogin instanceof LoginActivity ? $lastLogin->getLoginAt() : null,
        );
    }

    /**
     * @param iterable<UserEntity> $users
     *
     * @return list<User>
     */
    public function makeCollection(iterable $users): array
    {
        $collection = [];
        foreach ($users as $user) {
            $collection[] = $this->make($user);
        }

        return $collection;
    }
}
