<?php

declare(strict_types=1);

namespace PublicationApi\Tests\Unit\Api;

use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Mockery;
use PublicationApi\Api\Uploads\Attachment\AttachmentUploadProcessor;
use PublicationApi\Domain\Upload\AttachmentUploadStatusService;
use PublicationApi\Domain\Upload\UploadStatus;
use PublicationApi\Domain\Upload\UploadValidationService;
use Shared\Domain\Publication\Attachment\Entity\AbstractAttachment;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Stream\StreamHasher;
use Shared\Domain\Upload\UploadService;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

use function hash;

final class AttachmentUploadProcessorTest extends UnitTestCase
{
    public function testProcessRejectsNonSeekableStreamWhenProcessedAttachmentHasHash(): void
    {
        $attachment = Mockery::mock(AbstractAttachment::class);
        $attachment->expects('getFileInfo->getHash')->andReturn(hash(StreamHasher::ALGORITHM, 'stored content'));
        $statusService = Mockery::mock(AttachmentUploadStatusService::class);
        $statusService->expects('getUploadStatus')->with($attachment)->andReturn(UploadStatus::PROCESSED);

        $processor = new AttachmentUploadProcessor(
            $statusService,
            Mockery::mock(StreamHasher::class),
            Mockery::mock(UploadValidationService::class),
            Mockery::mock(UploadService::class),
            Mockery::mock(MessageBusInterface::class),
        );

        $this->expectException(InvalidArgumentException::class);
        $processor->process(
            Mockery::mock(AbstractDossier::class),
            $attachment,
            new NoSeekStream(Utils::streamFor('new content')),
        );
    }
}
