<?php

declare(strict_types=1);

namespace Shared\Service\Security\Authorization;

use Shared\Domain\Organisation\Organisation;
use Shared\Service\Security\OrganisationSwitcher;
use Shared\Service\Security\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Webmozart\Assert\Assert;

use function array_any;
use function array_key_exists;
use function count;
use function in_array;
use function sprintf;

readonly class AuthorizationMatrix
{
    /**
     * @param array<string, array<string, list<string>>> $roles
     */
    public function __construct(
        private Security $security,
        private AuthorizationCheckerInterface $authorizationChecker,
        private OrganisationSwitcher $organisationSwitcher,
        #[Autowire(param: 'authorization_matrix')]
        private array $roles,
    ) {
    }

    /**
     * @return list<list<string>>
     */
    public function getAuthorizedMatches(string $prefix, string $permission): array
    {
        return $this->findMatches($prefix, $permission);
    }

    public function isAuthorized(string $prefix, string $permission): bool
    {
        return $this->security->getUser() instanceof User && count($this->findMatches($prefix, $permission)) > 0;
    }

    /**
     * @return list<list<string>>
     */
    protected function findMatches(string $prefix, string $permission): array
    {
        $key = sprintf('%s.%s', $prefix, $permission);
        $matches = [];

        foreach ($this->roles as $role => $permissions) {
            if (! array_key_exists($key, $permissions)) {
                continue;
            }

            if (! $this->authorizationChecker->isGranted($role)) {
                continue;
            }

            $matches[] = $permissions[$key];
        }

        return $matches;
    }

    public function hasFilter(string $prefix, string $permission, AuthorizationMatrixFilter $filter): bool
    {
        return array_any($this->findMatches($prefix, $permission), static fn ($filters) => in_array($filter->value, $filters, true));
    }

    public function getActiveOrganisation(): Organisation
    {
        $user = $this->security->getUser();
        if (! $user instanceof UserInterface) {
            throw AuthorizationMatrixException::forNoActiveUser();
        }
        Assert::isInstanceOf($user, User::class);

        return $this->organisationSwitcher->getActiveOrganisation($user);
    }
}
