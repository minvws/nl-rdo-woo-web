<?php

declare(strict_types=1);

namespace Shared\Domain\Ingest\Content\Extractor\Tika;

use Shared\Domain\Ingest\Content\ContentExtractLogContext;
use Shared\Domain\Ingest\Content\Extractor\ContentExtractorInterface;
use Shared\Domain\Ingest\Content\Extractor\ContentExtractorKey;
use Shared\Domain\Ingest\Content\FileReferenceInterface;
use Shared\Domain\Publication\EntityWithFileInfo;

use function is_string;
use function trim;

readonly class TikaExtractor implements ContentExtractorInterface
{
    public function __construct(
        private TikaService $tikaService,
    ) {
    }

    public function getContent(EntityWithFileInfo $entity, FileReferenceInterface $fileReference): string
    {
        $source = $fileReference->getStream();
        try {
            $response = $this->tikaService->extract(
                source: $source,
                contentType: $entity->getFileInfo()->getNormalizedMimeType(),
                logContext: ContentExtractLogContext::forEntity($entity),
            );
        } finally {
            $source->close();
        }

        $content = $response['X-TIKA:content'] ?? null;

        return is_string($content) ? trim($content) : '';
    }

    public function supports(EntityWithFileInfo $entity): bool
    {
        return $entity->getFileInfo()->getNormalizedMimeType() !== '';
    }

    public function getKey(): ContentExtractorKey
    {
        return ContentExtractorKey::TIKA;
    }
}
