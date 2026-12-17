<?php

declare(strict_types=1);

namespace Shared\Service\RabbitMq;

use RuntimeException;
use Throwable;

use function sprintf;

class RabbitMqManagementException extends RuntimeException
{
    public static function forFailedRequest(string $path, Throwable $previous): self
    {
        return new self(sprintf('RabbitMQ management request to %s failed: %s', $path, $previous->getMessage()), 0, $previous);
    }

    public static function forUnexpectedStatusCode(string $path, int $statusCode): self
    {
        return new self(sprintf('RabbitMQ management request to %s returned status code %d', $path, $statusCode));
    }
}
