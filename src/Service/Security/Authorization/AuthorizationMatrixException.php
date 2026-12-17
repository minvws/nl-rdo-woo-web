<?php

declare(strict_types=1);

namespace Shared\Service\Security\Authorization;

use RuntimeException;

class AuthorizationMatrixException extends RuntimeException
{
    public static function forNoActiveUser(): self
    {
        return new self('No active user to get active organisation for');
    }
}
