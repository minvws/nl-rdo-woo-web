<?php

declare(strict_types=1);

namespace Shared\Domain\Ingest\Content;

use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

readonly class FileReference implements FileReferenceInterface
{
    public function __construct(
        private string $contents,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public static function forContentExtractOptions(
        ContentExtractOptions $options,
        StreamFactoryInterface $streamFactory,
    ): self {
        $fileContents = $options->getFileContents();
        if ($fileContents === null) {
            throw ContentExtractException::forNoFileContentsInContentExtractOptions();
        }

        return new self($fileContents, $streamFactory);
    }

    public function getStream(): StreamInterface
    {
        return $this->streamFactory->createStream($this->contents);
    }
}
