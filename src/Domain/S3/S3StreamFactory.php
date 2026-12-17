<?php

declare(strict_types=1);

namespace Shared\Domain\S3;

use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

use function sprintf;

readonly class S3StreamFactory implements S3ObjectStreamFactory
{
    public function __construct(
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function createReadOnlyStream(string $bucketName, string $key): StreamInterface
    {
        return $this->createStream($bucketName, $key, StreamMode::READ_ONLY);
    }

    public function createWriteOnlyStream(string $bucketName, string $key): StreamInterface
    {
        return $this->createStream($bucketName, $key, StreamMode::WRITE_ONLY);
    }

    private function createStream(string $bucketName, string $key, StreamMode $mode): StreamInterface
    {
        return $this->streamFactory->createStreamFromFile(
            sprintf('s3://%s/%s', $bucketName, $key),
            $mode->value,
        );
    }
}
