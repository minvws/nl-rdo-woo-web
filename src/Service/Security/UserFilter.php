<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Shared\Domain\Organisation\Organisation;

final readonly class UserFilter
{
    public function __construct(
        public ?string $search = null,
        public ?Organisation $organisation = null,
        public bool $onlySitewideRoles = false,
        public ?string $role = null,
        public ?bool $isEnabled = null,
    ) {
    }
}
