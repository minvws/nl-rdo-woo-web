<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Security;

use Mockery;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Service\Security\DossierUpdateVoter;
use Shared\Tests\Unit\UnitTestCase;
use stdClass;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class DossierUpdateVoterTest extends UnitTestCase
{
    public function testAbstainForOtherAttribute(): void
    {
        $token = Mockery::mock(TokenInterface::class);
        $dossier = Mockery::mock(AbstractDossier::class);

        $voter = new DossierUpdateVoter();

        self::assertSame(
            VoterInterface::ACCESS_ABSTAIN,
            $voter->vote($token, $dossier, [$this->getFaker()->word()]),
        );
    }

    public function testAbstainForOtherSubject(): void
    {
        $token = Mockery::mock(TokenInterface::class);

        $voter = new DossierUpdateVoter();

        self::assertSame(
            VoterInterface::ACCESS_ABSTAIN,
            $voter->vote($token, new stdClass(), [DossierUpdateVoter::UPDATE]),
        );
    }

    public function testAccessGrantedForDossierNotCreatedByApi(): void
    {
        $token = Mockery::mock(TokenInterface::class);
        $dossier = Mockery::mock(AbstractDossier::class);
        $dossier->expects('isCreatedByApi')->andReturnFalse();

        $voter = new DossierUpdateVoter();

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($token, $dossier, [DossierUpdateVoter::UPDATE]),
        );
    }

    public function testAccessDeniedForDossierCreatedByApi(): void
    {
        $token = Mockery::mock(TokenInterface::class);
        $dossier = Mockery::mock(AbstractDossier::class);
        $dossier->expects('isCreatedByApi')->andReturnTrue();

        $voter = new DossierUpdateVoter();

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($token, $dossier, [DossierUpdateVoter::UPDATE]),
        );
    }
}
