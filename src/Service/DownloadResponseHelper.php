<?php

declare(strict_types=1);

namespace Shared\Service;

use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Shared\Domain\Publication\BatchDownload\BatchDownload;
use Shared\Domain\Publication\BatchDownload\BatchDownloadStorage;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Service\Storage\EntityStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function fpassthru;
use function sprintf;

readonly class DownloadResponseHelper
{
    private const int CHUNK_SIZE = 65_536;

    public function __construct(
        private EntityStorageService $entityStorageService,
        private BatchDownloadStorage $batchDownloadStorage,
        private DownloadFilenameGenerator $filenameGenerator,
    ) {
    }

    public function getReponseForEntityAndStream(?EntityWithFileInfo $entity, ?StreamInterface $stream): StreamedResponse
    {
        if (! $entity instanceof EntityWithFileInfo || ! $entity->getFileInfo()->isUploaded()) {
            throw new NotFoundHttpException('File is not available for download');
        }

        if (! $stream instanceof StreamInterface) {
            throw new NotFoundHttpException('File is not available for download');
        }

        $filename = $this->filenameGenerator->getFileName($entity);
        $contentDisposition = $entity->getFileInfo()->getMimetype() === 'application/pdf' ? 'inline' : 'attachment';

        $response = $this->createStreamedResponse($stream);
        $response->headers->set('Content-Type', $entity->getFileInfo()->getMimetype());
        $response->headers->set('Content-Length', (string) $entity->getFileInfo()->getSize());
        $response->headers->set('Last-Modified', $entity->getUpdatedAt()->format('D, d M Y H:i:s') . ' GMT');
        $response->headers->set('Content-Disposition', sprintf('%s; filename="%s"', $contentDisposition, $filename));

        return $response;
    }

    public function createStreamedResponse(StreamInterface $stream): StreamedResponse
    {
        return new StreamedResponse(static function () use ($stream): void {
            try {
                while (($chunk = $stream->read(self::CHUNK_SIZE)) !== '') {
                    print $chunk;
                }

                if (! $stream->eof()) {
                    throw new RuntimeException('Stream stalled before reaching EOF');
                }
            } finally {
                $stream->close();
            }
        });
    }

    public function getResponseForEntityWithFileInfo(?EntityWithFileInfo $entity): StreamedResponse
    {
        if (! $entity instanceof EntityWithFileInfo || ! $entity->getFileInfo()->isUploaded()) {
            throw new NotFoundHttpException('File is not available for download');
        }

        $stream = $this->entityStorageService->retrieveResourceEntity($entity);

        return $this->getReponseForEntityAndStream($entity, $stream);
    }

    public function getResponseForBatchDownload(BatchDownload $batch): StreamedResponse
    {
        $stream = $this->batchDownloadStorage->getFileStreamForBatch($batch);
        if (! $stream) {
            throw new NotFoundHttpException();
        }

        $response = new StreamedResponse();
        $response->headers->set('Content-Type', 'application/zip');
        $response->headers->set('Content-Length', (string) $batch->getSize());
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $batch->getFilename() . '"');
        $response->headers->set('Cache-Control', 'no-store');
        $response->setCallback(static function () use ($stream) {
            fpassthru($stream);
        });

        return $response;
    }
}
