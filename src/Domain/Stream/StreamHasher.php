<?php

declare(strict_types=1);

namespace Shared\Domain\Stream;

use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

use function hash_final;
use function hash_init;
use function hash_update;
use function strlen;

readonly class StreamHasher
{
    public const string ALGORITHM = 'sha256';

    private const int CHUNK_SIZE = 65_536;

    public function __construct(private StreamFactoryInterface $streamFactory)
    {
    }

    public function hash(StreamInterface $stream): string
    {
        if (! $stream->isReadable()) {
            throw UnreliableStreamHashException::notReadable();
        }

        try {
            $position = $stream->tell();
        } catch (RuntimeException $exception) {
            throw UnreliableStreamHashException::positionUnknown($exception);
        }

        $isSeekable = $stream->isSeekable();
        if (! $isSeekable && $position !== 0) {
            throw UnreliableStreamHashException::partiallyConsumed($position);
        }

        try {
            if ($isSeekable) {
                $this->rewind($stream);
            }

            return $this->hashFromBeginning($stream);
        } finally {
            if ($isSeekable) {
                $this->restorePosition($stream, $position);
            }
        }
    }

    public function hashFile(string $path): string
    {
        try {
            $stream = $this->streamFactory->createStreamFromFile($path, 'rb');
        } catch (RuntimeException $exception) {
            throw UnreliableStreamHashException::cannotOpenFile($path, $exception);
        }

        try {
            return $this->hash($stream);
        } finally {
            $stream->close();
        }
    }

    private function rewind(StreamInterface $stream): void
    {
        try {
            $stream->rewind();
        } catch (RuntimeException $exception) {
            throw UnreliableStreamHashException::cannotRewind($exception);
        }
    }

    private function restorePosition(StreamInterface $stream, int $position): void
    {
        try {
            $stream->seek($position);
        } catch (RuntimeException $exception) {
            throw UnreliableStreamHashException::cannotRestorePosition($position, $exception);
        }
    }

    private function hashFromBeginning(StreamInterface $stream): string
    {
        $hashContext = hash_init(self::ALGORITHM);
        $bytesRead = 0;

        while (! $stream->eof()) {
            try {
                $chunk = $stream->read(self::CHUNK_SIZE);
            } catch (RuntimeException $exception) {
                throw UnreliableStreamHashException::readFailed($bytesRead, $exception);
            }

            if ($chunk === '') {
                $this->assertEndOfStream($stream, $bytesRead);
                continue;
            }

            hash_update($hashContext, $chunk);
            $bytesRead += strlen($chunk);
        }

        $size = $stream->getSize();
        if ($size !== null && $size !== $bytesRead) {
            throw UnreliableStreamHashException::sizeMismatch($size, $bytesRead);
        }

        return hash_final($hashContext);
    }

    private function assertEndOfStream(StreamInterface $stream, int $bytesRead): void
    {
        if (! $stream->eof()) {
            throw UnreliableStreamHashException::stalledRead($bytesRead);
        }
    }
}
