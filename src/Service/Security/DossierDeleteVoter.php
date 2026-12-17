<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Shared\Domain\Publication\Dossier\AbstractDossier;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Webmozart\Assert\Assert;

class DossierDeleteVoter extends Voter
{
    public const string DELETE = 'AuthMatrix.dossier.delete';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::DELETE && $subject instanceof AbstractDossier;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        Assert::isInstanceOf($subject, AbstractDossier::class);

        return ! $subject->isCreatedByApi();
    }
}
