<?php

declare(strict_types=1);

namespace Shared\Domain\Stream;

use RuntimeException;
use Throwable;

use function sprintf;

final class UnreliableStreamHashException extends RuntimeException
{
    public static function notReadable(): self
    {
        return new self('Cannot hash an unreadable stream.');
    }

    public static function positionUnknown(Throwable $previous): self
    {
        return new self('Cannot determine the stream position for reliable hashing.', previous: $previous);
    }

    public static function partiallyConsumed(int $position): self
    {
        return new self(sprintf('Cannot hash a non-seekable stream at position %d.', $position));
    }

    public static function stalledRead(int $bytesRead): self
    {
        return new self(sprintf('Stream stopped yielding data after %d bytes without reaching EOF.', $bytesRead));
    }

    public static function sizeMismatch(int $expected, int $actual): self
    {
        return new self(sprintf('Stream size mismatch: expected %d bytes, read %d.', $expected, $actual));
    }

    public static function cannotOpenFile(string $path, Throwable $previous): self
    {
        return new self(sprintf('Cannot open file for hashing: %s', $path), previous: $previous);
    }

    public static function cannotRewind(Throwable $previous): self
    {
        return new self('Cannot rewind the stream for reliable hashing.', previous: $previous);
    }

    public static function cannotRestorePosition(int $position, Throwable $previous): self
    {
        return new self(sprintf('Cannot restore the stream position to %d after hashing.', $position), previous: $previous);
    }

    public static function readFailed(int $bytesRead, Throwable $previous): self
    {
        return new self(sprintf('Could not read the stream after %d bytes.', $bytesRead), previous: $previous);
    }
}
