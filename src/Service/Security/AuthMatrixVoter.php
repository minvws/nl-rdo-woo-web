<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

use function count;
use function explode;
use function str_starts_with;

class AuthMatrixVoter extends Voter
{
    private const string MARKER = 'AuthMatrix';

    public function __construct(
        private readonly AuthorizationMatrix $authorizationMatrix,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (! str_starts_with($attribute, self::MARKER . '.')) {
            return false;
        }

        return $subject === null || $subject instanceof AbstractDossier;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (! $this->isUserAllowed($token->getUser())) {
            return false;
        }

        $parts = explode('.', $attribute, 3);
        if (count($parts) !== 3) {
            return false;
        }

        [$marker, $prefix, $permission] = $parts;
        if ($marker !== self::MARKER) {
            return false;
        }

        if (! $this->authorizationMatrix->isAuthorized($prefix, $permission)) {
            return false;
        }

        if ($subject instanceof AbstractDossier) {
            return $this->isDossierAllowedForUser($subject, $prefix, $permission);
        }

        return true;
    }

    private function isDossierAllowedForUser(AbstractDossier $dossier, string $prefix, string $permission): bool
    {
        if ($dossier->getOrganisation() !== $this->authorizationMatrix->getActiveOrganisation()) {
            return false;
        }

        // If we need to filter on published, make sure the current user is allowed to access this dossier
        if (
            ! $dossier->getStatus()->isNewOrConcept()
            && ! $this->authorizationMatrix->hasFilter($prefix, $permission, AuthorizationMatrixFilter::PUBLISHED_DOSSIERS)
        ) {
            return false;
        }

        // If we need to filter on unpublished, make sure the current user is allowed to access this dossier
        if (
            $dossier->getStatus()->isNewOrConcept()
            && ! $this->authorizationMatrix->hasFilter($prefix, $permission, AuthorizationMatrixFilter::UNPUBLISHED_DOSSIERS)
        ) {
            return false;
        }

        return true;
    }

    private function isUserAllowed(?UserInterface $user): bool
    {
        if (! $user instanceof UserInterface) {
            return false;
        }

        if (! $user instanceof User) {
            return false;
        }

        return $user->isEnabled();
    }
}
