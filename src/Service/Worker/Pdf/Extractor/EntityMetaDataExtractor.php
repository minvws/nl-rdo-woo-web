<?php

declare(strict_types=1);

namespace Shared\Service\Worker\Pdf\Extractor;

use Exception;
use Psr\Cache\CacheItemInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;
use Shared\Domain\Ingest\Content\ContentExtractLogContext;
use Shared\Domain\Ingest\Content\Extractor\Tika\TikaService;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Search\Index\SubType\SubTypeIndexer;
use Shared\Service\Storage\EntityStorageService;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Webmozart\Assert\Assert;

use function sprintf;

use const INF;

/**
 * Extracts PDF metadata and indexes the entity.
 */
readonly class EntityMetaDataExtractor implements EntityExtractorInterface
{
    private const string CACHE_KEY_FORMAT = '%s-tika-metadata-v2';

    public function __construct(
        private LoggerInterface $logger,
        private EntityStorageService $entityStorageService,
        private SubTypeIndexer $subTypeIndexer,
        private TikaService $tika,
        #[Target('metadataExtractCache')]
        private CacheInterface $metadataExtractCache,
    ) {
    }

    public function extract(EntityWithFileInfo $entity, bool $forceRefresh = false): void
    {
        $hash = $entity->getFileInfo()->getHash();
        Assert::notNull($hash, 'Cannot generate cache key for entity without hash in FileInfo');

        $metadata = $this->metadataExtractCache->get(
            sprintf(self::CACHE_KEY_FORMAT, $hash),
            function (CacheItemInterface $_item, bool &$save) use ($entity): ?array {
                $metadata = $this->extractMetadataFromPdf($entity);
                $save = $metadata !== null;

                return $metadata;
            },
            beta: $forceRefresh ? INF : null,
        );

        $this->indexEntity($entity, $metadata);
    }

    /**
     * @return array<array-key, string|list<string>>|null
     */
    private function extractMetadataFromPdf(EntityWithFileInfo $entity): ?array
    {
        $source = $this->entityStorageService->retrieveResourceEntity($entity);
        if (! $source instanceof StreamInterface) {
            $this->logger->error('Failed to read file from storage', [
                'id' => $entity->getId(),
                'class' => $entity::class,
            ]);

            return null;
        }

        try {
            return $this->tika->extractMetadata(
                source: $source,
                logContext: ContentExtractLogContext::forEntity($entity),
            );
        } finally {
            $source->close();
        }
    }

    /**
     * @param array<array-key, string|list<string>>|null $metadata null keeps the existing indexed metadata
     */
    private function indexEntity(EntityWithFileInfo $entity, ?array $metadata): void
    {
        try {
            $this->subTypeIndexer->index($entity, $metadata);
        } catch (Exception $e) {
            $this->logger->error('Failed to create document', [
                'id' => $entity->getId(),
                'class' => $entity::class,
                'exception' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
