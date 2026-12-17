<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Shared\Domain\Publication\Dossier\AbstractDossier;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Webmozart\Assert\Assert;

class DossierUpdateVoter extends Voter
{
    public const string UPDATE = 'AuthMatrix.dossier.update';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::UPDATE && $subject instanceof AbstractDossier;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        Assert::isInstanceOf($subject, AbstractDossier::class);

        return ! $subject->isCreatedByApi();
    }
}
