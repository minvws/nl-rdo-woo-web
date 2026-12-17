<?php

declare(strict_types=1);

namespace Admin\Domain\Authentication;

use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Condition\TwoFactorConditionInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

readonly class TwoFactorEnabledCondition implements TwoFactorConditionInterface
{
    public function __construct(
        #[Autowire(env: 'bool:TWO_FACTOR_ENABLED')]
        private bool $enabled,
    ) {
    }

    public function shouldPerformTwoFactorAuthentication(AuthenticationContextInterface $context): bool
    {
        return $this->enabled;
    }
}
