<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Ingest\Process\TikaOnly;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Mockery;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Shared\Domain\Ingest\Content\ContentExtractCache;
use Shared\Domain\Ingest\Content\ContentExtractOptions;
use Shared\Domain\Ingest\Content\Extractor\ContentExtractorKey;
use Shared\Domain\Ingest\Process\TikaOnly\IngestTikaOnlyCommand;
use Shared\Domain\Ingest\Process\TikaOnly\IngestTikaOnlyHandler;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\FileInfo;
use Shared\Domain\Search\Index\SubType\SubTypeIndexer;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Uid\Uuid;

use function array_values;

final class IngestTikaOnlyHandlerTest extends UnitTestCase
{
    private EntityManagerInterface&MockInterface $doctrine;
    private ContentExtractCache&MockInterface $contentExtractCache;
    private SubTypeIndexer&MockInterface $subTypeIndexer;
    private LoggerInterface&MockInterface $logger;
    private EntityRepository&MockInterface $repository;
    private IngestTikaOnlyHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctrine = Mockery::mock(EntityManagerInterface::class);
        $this->contentExtractCache = Mockery::mock(ContentExtractCache::class);
        $this->subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $this->logger = Mockery::mock(LoggerInterface::class);
        $this->repository = Mockery::mock(EntityRepository::class);

        $this->handler = new IngestTikaOnlyHandler(
            $this->doctrine,
            $this->logger,
            $this->contentExtractCache,
            $this->subTypeIndexer,
        );
    }

    public function testInvokeLogsWarningAndReturnsEarlyWhenEntityIsNotFound(): void
    {
        $command = new IngestTikaOnlyCommand(
            Uuid::v6(),
            Document::class,
            false,
        );

        $this->doctrine->expects('getRepository')->with(Document::class)->andReturn($this->repository);

        $this->repository->expects('find')->andReturnNull();

        $this->logger->expects('warning');

        $this->handler->__invoke($command);
    }

    public function testInvokeLogsWarningAndReturnsEarlyWhenFileIsNotUploaded(): void
    {
        $doctrine = Mockery::mock(EntityManagerInterface::class);
        $logger = Mockery::mock(LoggerInterface::class);
        $contentExtractCache = Mockery::mock(ContentExtractCache::class);
        $subTypeIndexer = Mockery::mock(SubTypeIndexer::class);
        $entityRepository = Mockery::mock(EntityRepository::class);

        $entityId = Uuid::v6();
        $command = new IngestTikaOnlyCommand(
            $entityId,
            Document::class,
            false,
        );

        $fileInfo = new FileInfo();
        $fileInfo->setUploaded(false);

        $entity = Mockery::mock(Document::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $doctrine->expects('getRepository')->with(Document::class)->andReturn($entityRepository);
        $entityRepository->expects('find')->with($entityId)->andReturn($entity);

        $logger->expects('warning')->with('No uploaded file found in IngestTikaOnlyHandler', [
            'id' => $entityId->toRfc4122(),
            'class' => Document::class,
        ]);

        $handler = new IngestTikaOnlyHandler(
            $doctrine,
            $logger,
            $contentExtractCache,
            $subTypeIndexer,
        );
        $handler->__invoke($command);
    }

    public function testInvokeIndexesNonPaginatableFileAsPageOne(): void
    {
        $fileInfo = new FileInfo();
        $fileInfo->setUploaded(true);
        $fileInfo->setPaginatable(false);

        $entity = Mockery::mock(Document::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $command = new IngestTikaOnlyCommand(
            Uuid::v6(),
            $entityClass = $entity::class,
            false,
        );

        $this->doctrine->expects('getRepository')->with($entityClass)->andReturn($this->repository);

        $this->repository->expects('find')->andReturn($entity);

        $text = "lorem ipsum tika\nlorem ipsum tesseract";

        $this->contentExtractCache
            ->expects('getCombinedExtracts')
            ->with($entity, Mockery::on(
                static function (ContentExtractOptions $options): bool {
                    self::assertEquals([ContentExtractorKey::TIKA], array_values($options->getEnabledExtractors()));

                    return true;
                },
            ))
            ->andReturn($text);

        $indexedPages = [];
        $this->subTypeIndexer
            ->expects('index')
            ->with(
                $entity,
                [],
                Mockery::on(static function (array $pages) use (&$indexedPages): bool {
                    $indexedPages = $pages;

                    return true;
                }),
            );

        $this->handler->__invoke($command);

        self::assertSame(
            [
                [
                    'page_nr' => 1,
                    'content' => $text,
                ],
            ],
            $indexedPages,
        );
    }

    public function testInvokeLogsErrorWhenElasticIndexFails(): void
    {
        $fileInfo = new FileInfo();
        $fileInfo->setUploaded(true);
        $fileInfo->setPaginatable(false);

        $entity = Mockery::mock(Document::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);
        $entity
            ->expects('getId')
            ->andReturn($entityId = Mockery::mock(Uuid::class));

        $command = new IngestTikaOnlyCommand(
            Uuid::v6(),
            $entityClass = $entity::class,
            false,
        );

        $this->doctrine->expects('getRepository')->with($entityClass)->andReturn($this->repository);

        $this->repository->expects('find')->andReturn($entity);

        $text = "lorem ipsum tika\nlorem ipsum tesseract";

        $this->contentExtractCache
            ->expects('getCombinedExtracts')
            ->with($entity, Mockery::on(
                static function (ContentExtractOptions $options): bool {
                    self::assertEquals([ContentExtractorKey::TIKA], array_values($options->getEnabledExtractors()));

                    return true;
                },
            ))
            ->andReturn($text);

        $this->subTypeIndexer
            ->expects('index')
            ->with(
                $entity,
                [],
                [
                    [
                        'page_nr' => 1,
                        'content' => $text,
                    ],
                ],
            )
            ->andThrow($thrownException = new RuntimeException('oops'));

        $this->logger
            ->expects('error')
            ->with('Failed to index tika content as page', [
                'id' => $entityId,
                'class' => $entity::class,
                'exception' => $thrownException->getMessage(),
            ]);

        $this->expectExceptionObject($thrownException);

        $this->handler->__invoke($command);
    }
}
