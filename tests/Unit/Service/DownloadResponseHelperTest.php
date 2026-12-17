<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service;

use GuzzleHttp\Psr7\HttpFactory;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Shared\Domain\Publication\BatchDownload\BatchDownload;
use Shared\Domain\Publication\BatchDownload\BatchDownloadStorage;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Stream\StreamFactory;
use Shared\Service\DownloadFilenameGenerator;
use Shared\Service\DownloadResponseHelper;
use Shared\Service\Storage\EntityStorageService;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function fopen;
use function fwrite;
use function ob_get_clean;
use function ob_start;
use function rewind;

class DownloadResponseHelperTest extends UnitTestCase
{
    private DownloadResponseHelper $responseHelper;
    private BatchDownloadStorage&MockInterface $batchDownloadStorage;
    private DownloadFilenameGenerator&MockInterface $filenameGenerator;
    private EntityStorageService&MockInterface $entityStorageService;

    protected function setUp(): void
    {
        $this->entityStorageService = Mockery::mock(EntityStorageService::class);
        $this->batchDownloadStorage = Mockery::mock(BatchDownloadStorage::class);
        $this->filenameGenerator = Mockery::mock(DownloadFilenameGenerator::class);

        $this->responseHelper = new DownloadResponseHelper(
            $this->entityStorageService,
            $this->batchDownloadStorage,
            $this->filenameGenerator,
        );

        parent::setUp();
    }

    public function testGetResponseForEntityWithFileInfoThrowsExceptionWhenEntityIsMissing(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->responseHelper->getResponseForEntityWithFileInfo(null);
    }

    public function testGetResponseForEntityWithFileInfoThrowsExceptionWhenEntityHasNoUpload(): void
    {
        $entity = Mockery::mock(Document::class);
        $entity->expects('getFileInfo->isUploaded')->andReturnFalse();

        $this->expectException(NotFoundHttpException::class);

        $this->responseHelper->getResponseForEntityWithFileInfo($entity);
    }

    public function testGetResponseForEntityWithFileInfoThrowsExceptionWhenUploadCannotBeRetrievedFromStorage(): void
    {
        $entity = Mockery::mock(Document::class);
        $entity->expects('getFileInfo->isUploaded')
            ->times(2)
            ->andReturnTrue();

        $this->entityStorageService->expects('retrieveResourceEntity')->with($entity)->andReturnNull();

        $this->expectException(NotFoundHttpException::class);

        $this->responseHelper->getResponseForEntityWithFileInfo($entity);
    }

    #[DataProvider('getResponseProvider')]
    public function testGetResponseForEntityWithPdf(string $type, string $mimetype): void
    {
        $entity = Mockery::mock(Document::class);
        $entity->expects('getFileInfo->isUploaded')->times(2)->andReturnTrue();
        $entity->expects('getFileInfo->getMimeType')->twice()->andReturn($mimetype);
        $entity->expects('getFileInfo->getSize')->andReturn(456);
        $entity->expects('getUpdatedAt->format')->andReturn('Wed, 27 Nov 2024 11:56:18 GMT');

        $stream = new StreamFactory(new HttpFactory())->createStream($expectedOutput = 'foo bar');

        $this->entityStorageService->expects('retrieveResourceEntity')->with($entity)->andReturn($stream);

        $this->filenameGenerator->expects('getFileName')->with($entity)->andReturn('123.' . $type);

        $response = $this->responseHelper->getResponseForEntityWithFileInfo($entity);

        ob_start();
        $response->sendContent();
        $output = ob_get_clean();

        self::assertEquals(
            $expectedOutput,
            $output,
        );

        $headers = $response->headers->all();
        unset($headers['date']);
        $this->assertMatchesSnapshot($headers);
    }

    /**
     * @return array<string, array{type: string, mimetype: string}>
     */
    public static function getResponseProvider(): array
    {
        return [
            'pdf' => [
                'type' => 'pdf',
                'mimetype' => 'application/pdf',
            ],
            'doc' => [
                'type' => 'doc',
                'mimetype' => 'application/msword',
            ],
        ];
    }

    public function testCreateStreamedResponseThrowsAndClosesStreamWhenReadStallsBeforeEof(): void
    {
        $stream = Mockery::mock(StreamInterface::class);
        $stream->expects('eof')->andReturnFalse();
        $stream->expects('read')->with(65_536)->andReturn('');
        $stream->expects('close');

        $response = $this->responseHelper->createStreamedResponse($stream);

        $this->expectExceptionObject(new RuntimeException('Stream stalled before reaching EOF'));

        $response->sendContent();
    }

    public function testGetResponseForBatchDownloadSuccessful(): void
    {
        $batch = Mockery::mock(BatchDownload::class);
        $batch->expects('getSize')->andReturn($size = '123');
        $batch->expects('getFilename')->andReturn('foo.bar');

        $stream = fopen('php://memory', 'r+');
        self::assertNotFalse($stream);
        fwrite($stream, $data = 'some dummy data');
        rewind($stream);

        $this->batchDownloadStorage->expects('getFileStreamForBatch')->with($batch)->andReturn($stream);

        $response = $this->responseHelper->getResponseForBatchDownload($batch);

        $this->assertEquals($size, $response->headers->get('Content-Length'));
        $this->assertStringContainsStringIgnoringCase('no-store', $response->headers->get('Cache-Control', ''));

        ob_start();
        $response->sendContent();
        $responseData = ob_get_clean();
        $this->assertEquals($data, $responseData);
    }

    public function testGetResponseForBatchDownloadThrowsNotFoundWhenStreamIsMissing(): void
    {
        $batch = Mockery::mock(BatchDownload::class);

        $this->batchDownloadStorage->expects('getFileStreamForBatch')->with($batch)->andReturnFalse();

        $this->expectException(NotFoundHttpException::class);
        $this->responseHelper->getResponseForBatchDownload($batch);
    }
}
