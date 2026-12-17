<?php

declare(strict_types=1);

namespace Shared\Service\Worker\Pdf\Extractor;

use Exception;
use Psr\Log\LoggerInterface;
use Shared\Domain\Ingest\Content\ContentExtractCache;
use Shared\Domain\Ingest\Content\ContentExtractOptions;
use Shared\Domain\Ingest\Process\PdfPage\PdfPageProcessingContext;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Search\Index\SubType\SubTypeIndexer;

/**
 * Extractor that will extract content from a single page from a given entity and index it into ES.
 */
readonly class PageContentExtractor
{
    public function __construct(
        private LoggerInterface $logger,
        private SubTypeIndexer $subTypeIndexer,
        private ContentExtractCache $contentExtractCache,
    ) {
    }

    public function extract(PdfPageProcessingContext $context): void
    {
        $extracts = $this->contentExtractCache->getCombinedExtracts(
            $context->getEntity(),
            ContentExtractOptions::create()
                ->withAllExtractors()
                ->withPageNumber($context->getPageNumber())
                ->withFileContents($context->getOptionalPageContents()),
        );

        $this->indexPage(
            $context->getEntity(),
            $context->getPageNumber(),
            $extracts,
        );
    }

    private function indexPage(EntityWithFileInfo $entity, int $pageNr, string $content): void
    {
        try {
            $this->subTypeIndexer->updatePage($entity, $pageNr, $content);
        } catch (Exception $e) {
            $this->logger->error('Failed to index page', [
                'id' => $entity->getId(),
                'class' => $entity::class,
                'pageNr' => $pageNr,
                'exception' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
