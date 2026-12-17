<?php

declare(strict_types=1);

namespace Admin\Tests\Unit\Domain\Authentication;

use Admin\Domain\Authentication\TwoFactorEnabledCondition;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Shared\Tests\Unit\UnitTestCase;

class TwoFactorEnabledConditionTest extends UnitTestCase
{
    #[TestWith([true])]
    #[TestWith([false])]
    public function testShouldPerformTwoFactorAuthenticationFollowsTheFlag(bool $enabled): void
    {
        $condition = new TwoFactorEnabledCondition($enabled);

        self::assertSame(
            $enabled,
            $condition->shouldPerformTwoFactorAuthentication(Mockery::mock(AuthenticationContextInterface::class)),
        );
    }
}
