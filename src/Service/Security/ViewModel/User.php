<?php

declare(strict_types=1);

namespace Shared\Service\Security\ViewModel;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

readonly class User
{
    /**
     * @param list<string> $organisationRoles
     * @param list<string> $sitewideRoles
     */
    public function __construct(
        public Uuid $id,
        public string $name,
        public string $email,
        public ?string $organisationName,
        public array $organisationRoles,
        public array $sitewideRoles,
        public bool $isEnabled,
        public ?DateTimeImmutable $lastLoginAt,
    ) {
    }
}
