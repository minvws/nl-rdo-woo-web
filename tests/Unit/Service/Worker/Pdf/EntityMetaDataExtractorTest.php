<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Worker\Pdf;

use Closure;
use GuzzleHttp\Psr7\HttpFactory;
use Mockery;
use Psr\Cache\CacheItemInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Shared\Domain\Ingest\Content\ContentExtractLogContext;
use Shared\Domain\Ingest\Content\Extractor\Tika\TikaService;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Publication\FileInfo;
use Shared\Domain\Search\Index\SubType\SubTypeIndexer;
use Shared\Domain\Stream\StreamFactory;
use Shared\Service\Storage\EntityStorageService;
use Shared\Service\Worker\Pdf\Extractor\EntityMetaDataExtractor;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Cache\CacheInterface;
use Webmozart\Assert\InvalidArgumentException;

use function sprintf;

final class EntityMetaDataExtractorTest extends UnitTestCase
{
    public function testExtractWithCacheMiss(): void
    {
        $hash = $this->getFaker()->sha256();

        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getHash')->andReturn($hash);

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);
        $entity->expects('getId')->andReturn($id = Uuid::v6());

        $cache = Mockery::mock(CacheInterface::class);
        $cache
            ->expects('get')
            ->with(sprintf('%s-tika-metadata-v2', $hash), Mockery::type('callable'), null)
            ->andReturnUsing(static function (string $key, Closure $callback): mixed {
                $save = true;

                return $callback(Mockery::mock(CacheItemInterface::class), $save);
            });

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->with($entity)
            ->andReturn($source = new StreamFactory(new HttpFactory())->createStream());

        $tika = Mockery::mock(TikaService::class);
        $tika
            ->expects('extractMetadata')
            ->with(
                Mockery::on(static function (StreamInterface $stream) use ($source): bool {
                    return $stream === $source;
                }),
                'application/pdf',
                Mockery::on(
                    static function (ContentExtractLogContext $context) use ($id): bool {
                        self::assertEquals($id->toRfc4122(), $context->id);

                        return true;
                    },
                ),
            )
            ->andReturn($metadata = ['dc:title' => 'Title', 'dc:creator' => ['Alice', 'Bob']]);

        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->with($entity, $metadata);

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );
        $extractor->extract($entity);
    }

    public function testExtractWithCacheHit(): void
    {
        $hash = $this->getFaker()->sha256();

        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getHash')->andReturn($hash);

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $cache = Mockery::mock(CacheInterface::class);
        $cache
            ->expects('get')
            ->with(sprintf('%s-tika-metadata-v2', $hash), Mockery::type('callable'), null)
            ->andReturn($metadata = ['key' => 'value']);

        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->with($entity, Mockery::on(function (array $data) use ($metadata) {
                $this->assertSame($metadata, $data);

                return true;
            }));

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            Mockery::mock(EntityStorageService::class),
            $subTypeIndexer,
            Mockery::mock(TikaService::class),
            $cache,
        );
        $extractor->extract($entity);
    }

    public function testTikaFailureIsNotCachedAndIndexesWithoutMetadataUntilExtractionSucceeds(): void
    {
        $hash = $this->getFaker()->sha256();

        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getHash')->twice()->andReturn($hash);

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->twice()->andReturn($fileInfo);
        $entity->expects('getId')->twice()->andReturn(Uuid::v6());

        $cache = new ArrayAdapter();

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->twice()
            ->with($entity)
            ->andReturnUsing(static fn () => new StreamFactory(new HttpFactory())->createStream());

        $tika = Mockery::mock(TikaService::class);
        $tika
            ->expects('extractMetadata')
            ->twice()
            ->andReturn(null, ['key' => 'recovered']);

        $indexed = [];
        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->twice()
            ->andReturnUsing(static function (EntityWithFileInfo $entity, ?array $metadata) use (&$indexed): void {
                $indexed[] = [$entity, $metadata];
            });

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );

        $extractor->extract($entity);

        self::assertFalse($cache->getItem(sprintf('%s-tika-metadata-v2', $hash))->isHit());

        $extractor->extract($entity);

        $item = $cache->getItem(sprintf('%s-tika-metadata-v2', $hash));
        self::assertTrue($item->isHit());
        self::assertSame(['key' => 'recovered'], $item->get());
        self::assertSame([
            [$entity, null],
            [$entity, ['key' => 'recovered']],
        ], $indexed);
    }

    public function testFailedForceRefreshIndexesWithoutMetadataAndKeepsCachedMetadata(): void
    {
        $hash = $this->getFaker()->sha256();
        $entity = $this->createWooDecisionDocument($hash);
        $cache = new ArrayAdapter();

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->twice()
            ->with($entity)
            ->andReturnUsing(static fn () => new StreamFactory(new HttpFactory())->createStream());

        $tika = Mockery::mock(TikaService::class);
        $tika
            ->expects('extractMetadata')
            ->twice()
            ->andReturn(['key' => 'existing'], null);

        $indexed = [];
        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->times(3)
            ->andReturnUsing(static function (EntityWithFileInfo $entity, ?array $metadata) use (&$indexed): void {
                $indexed[] = [$entity, $metadata];
            });

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );

        $extractor->extract($entity);
        $extractor->extract($entity, forceRefresh: true);

        $item = $cache->getItem(sprintf('%s-tika-metadata-v2', $hash));
        self::assertTrue($item->isHit());
        self::assertSame(['key' => 'existing'], $item->get());

        $extractor->extract($entity);

        self::assertSame([
            [$entity, ['key' => 'existing']],
            [$entity, null],
            [$entity, ['key' => 'existing']],
        ], $indexed);
    }

    public function testEmptyMetadataIsCachedAndSharedAcrossEntityTypesWithSameHash(): void
    {
        $hash = $this->getFaker()->sha256();
        $document = $this->createWooDecisionDocument($hash);

        $otherEntityFileInfo = Mockery::mock(FileInfo::class);
        $otherEntityFileInfo->expects('getHash')->andReturn($hash);

        $otherEntity = Mockery::mock(EntityWithFileInfo::class);
        $otherEntity->expects('getFileInfo')->andReturn($otherEntityFileInfo);

        $cache = new ArrayAdapter();

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->with($document)
            ->andReturnUsing(static fn () => new StreamFactory(new HttpFactory())->createStream());

        $tika = Mockery::mock(TikaService::class);
        $tika->expects('extractMetadata')->andReturn([]);

        $indexed = [];
        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->twice()
            ->andReturnUsing(static function (EntityWithFileInfo $entity, array $metadata) use (&$indexed): void {
                $indexed[] = [$entity, $metadata];
            });

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );

        $extractor->extract($document);
        $extractor->extract($otherEntity);

        self::assertSame([
            [$document, []],
            [$otherEntity, []],
        ], $indexed);
    }

    public function testForceRefreshReplacesOnlyTheMatchingHashCacheEntry(): void
    {
        $documentA = $this->createWooDecisionDocument($this->getFaker()->sha256());
        $documentB = $this->createWooDecisionDocument($this->getFaker()->sha256());
        $cache = new ArrayAdapter();

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->with($documentA)
            ->twice()
            ->andReturnUsing(static fn () => new StreamFactory(new HttpFactory())->createStream());
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->with($documentB)
            ->andReturnUsing(static fn () => new StreamFactory(new HttpFactory())->createStream());

        $tika = Mockery::mock(TikaService::class);
        $tika
            ->expects('extractMetadata')
            ->times(3)
            ->andReturn(
                ['key' => 'original'],
                ['key' => 'other-document'],
                ['key' => 'refreshed'],
            );

        $indexed = [];
        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->times(5)
            ->andReturnUsing(static function (EntityWithFileInfo $entity, array $metadata) use (&$indexed): void {
                $indexed[] = [$entity, $metadata];
            });

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );

        $extractor->extract($documentA);
        $extractor->extract($documentB);
        $extractor->extract($documentA, forceRefresh: true);
        $extractor->extract($documentB);
        $extractor->extract($documentA);

        self::assertSame([
            [$documentA, ['key' => 'original']],
            [$documentB, ['key' => 'other-document']],
            [$documentA, ['key' => 'refreshed']],
            [$documentB, ['key' => 'other-document']],
            [$documentA, ['key' => 'refreshed']],
        ], $indexed);
    }

    public function testStorageReadFailureIsNotCachedAndIndexesWithoutMetadataUntilLaterExtractionSucceeds(): void
    {
        $entity = $this->createWooDecisionDocument($this->getFaker()->sha256());
        $cache = new ArrayAdapter();

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->twice()
            ->with($entity)
            ->andReturn(
                null,
                new StreamFactory(new HttpFactory())->createStream(),
            );

        $logger = Mockery::mock(LoggerInterface::class);
        $logger
            ->expects('error')
            ->with('Failed to read file from storage', [
                'id' => $entity->getId(),
                'class' => $entity::class,
            ]);

        $tika = Mockery::mock(TikaService::class);
        $tika->expects('extractMetadata')->andReturn(['key' => 'recovered']);

        $indexed = [];
        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->twice()
            ->andReturnUsing(static function (EntityWithFileInfo $entity, ?array $metadata) use (&$indexed): void {
                $indexed[] = [$entity, $metadata];
            });

        $extractor = new EntityMetaDataExtractor(
            $logger,
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );

        $extractor->extract($entity);
        $extractor->extract($entity);

        self::assertSame([
            [$entity, null],
            [$entity, ['key' => 'recovered']],
        ], $indexed);
    }

    public function testExtractWhenIndexingOfEntityFails(): void
    {
        $hash = $this->getFaker()->sha256();

        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getHash')->andReturn($hash);

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);
        $entity->expects('getId')->times(2)->andReturn($entityUuid = Uuid::v6());

        $cache = Mockery::mock(CacheInterface::class);
        $cache
            ->expects('get')
            ->with(sprintf('%s-tika-metadata-v2', $hash), Mockery::type('callable'), null)
            ->andReturnUsing(static function (string $key, Closure $callback): mixed {
                $save = true;

                return $callback(Mockery::mock(CacheItemInterface::class), $save);
            });

        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $entityStorageService
            ->expects('retrieveResourceEntity')
            ->with($entity)
            ->andReturn($source = new StreamFactory(new HttpFactory())->createStream());

        $tika = Mockery::mock(TikaService::class);
        $tika
            ->expects('extractMetadata')
            ->with(
                Mockery::on(static function (StreamInterface $stream) use ($source): bool {
                    return $stream === $source;
                }),
                'application/pdf',
                Mockery::on(
                    static function (ContentExtractLogContext $context) use ($entityUuid): bool {
                        self::assertEquals($entityUuid->toRfc4122(), $context->id);

                        return true;
                    },
                ),
            )
            ->andReturn(['key' => 'value']);

        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $subTypeIndexer
            ->expects('index')
            ->with($entity, ['key' => 'value'])
            ->andThrow($exception = new RuntimeException('Failed to create document'));

        $logger = Mockery::mock(LoggerInterface::class);
        $logger
            ->expects('error')
            ->with('Failed to create document', [
                'id' => $entityUuid,
                'class' => $entity::class,
                'exception' => $exception->getMessage(),
            ]);

        $extractor = new EntityMetaDataExtractor(
            $logger,
            $entityStorageService,
            $subTypeIndexer,
            $tika,
            $cache,
        );

        $this->expectExceptionObject($exception);

        $extractor->extract($entity);
    }

    public function testExtractThrowsExceptionForEntityWithoutHash(): void
    {
        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getHash')->andReturnNull();

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $extractor = new EntityMetaDataExtractor(
            Mockery::mock(LoggerInterface::class),
            Mockery::mock(EntityStorageService::class),
            Mockery::mock(SubTypeIndexer::class),
            Mockery::mock(TikaService::class),
            Mockery::mock(CacheInterface::class),
        );

        $this->expectException(InvalidArgumentException::class);

        $extractor->extract($entity);
    }

    private function createWooDecisionDocument(string $hash): Document
    {
        $document = new Document();
        $document->getFileInfo()->setHash($hash);

        return $document;
    }
}
