<?php

declare(strict_types=1);

namespace Shared\Service\Worker;

use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Service\Worker\Pdf\Extractor\EntityMetaDataExtractor;

readonly class PdfProcessor
{
    public function __construct(
        private EntityMetaDataExtractor $metadataExtractor,
    ) {
    }

    public function processEntity(EntityWithFileInfo $entity, bool $forceRefresh = false): void
    {
        $this->metadataExtractor->extract($entity, $forceRefresh);
    }
}
