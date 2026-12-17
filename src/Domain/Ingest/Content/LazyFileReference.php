<?php

declare(strict_types=1);

namespace Shared\Domain\Ingest\Content;

use Psr\Http\Message\StreamInterface;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Service\Storage\EntityStorageService;

readonly class LazyFileReference implements FileReferenceInterface
{
    public function __construct(
        private EntityWithFileInfo $entity,
        private ContentExtractOptions $contentExtractOptions,
        private EntityStorageService $entityStorageService,
    ) {
    }

    public function getStream(): StreamInterface
    {
        if ($this->contentExtractOptions->hasPageNumber()) {
            throw ContentExtractException::forCannotCreateLazyFileReferenceForPage();
        }

        $stream = $this->entityStorageService->retrieveResourceEntity($this->entity);
        if (! $stream instanceof StreamInterface) {
            throw ContentExtractException::forCannotCreateLazyFileReference($this->entity);
        }

        return $stream;
    }
}
