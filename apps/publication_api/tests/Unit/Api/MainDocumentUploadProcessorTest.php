<?php

declare(strict_types=1);

namespace PublicationApi\Tests\Unit\Api;

use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Mockery;
use PublicationApi\Api\Uploads\MainDocument\MainDocumentUploadProcessor;
use PublicationApi\Domain\Upload\MainDocumentUploadStatusService;
use PublicationApi\Domain\Upload\UploadStatus;
use PublicationApi\Domain\Upload\UploadValidationService;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\MainDocument\AbstractMainDocument;
use Shared\Domain\Stream\StreamHasher;
use Shared\Domain\Upload\UploadService;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

use function hash;

final class MainDocumentUploadProcessorTest extends UnitTestCase
{
    public function testProcessRejectsNonSeekableStreamWhenProcessedMainDocumentHasHash(): void
    {
        $mainDocument = Mockery::mock(AbstractMainDocument::class);
        $mainDocument->expects('getFileInfo->getHash')->andReturn(hash(StreamHasher::ALGORITHM, 'stored content'));
        $statusService = Mockery::mock(MainDocumentUploadStatusService::class);
        $statusService->expects('getUploadStatus')->with($mainDocument)->andReturn(UploadStatus::PROCESSED);

        $processor = new MainDocumentUploadProcessor(
            $statusService,
            Mockery::mock(StreamHasher::class),
            Mockery::mock(UploadValidationService::class),
            Mockery::mock(UploadService::class),
            Mockery::mock(MessageBusInterface::class),
        );

        $this->expectException(InvalidArgumentException::class);
        $processor->process(
            Mockery::mock(AbstractDossier::class),
            $mainDocument,
            new NoSeekStream(Utils::streamFor('new content')),
        );
    }
}
