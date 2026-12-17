<?php

declare(strict_types=1);

namespace Shared\Domain\Upload\Process;

use League\Flysystem\FilesystemOperator;
use Psr\Http\Message\StreamFactoryInterface;
use Shared\Domain\Department\Department;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Publication\SourceType;
use Shared\Domain\Stream\StreamHasher;
use Shared\Domain\Upload\AssetsNamer;
use Shared\Domain\Upload\Exception\UploadException;
use Shared\Domain\Upload\UploadEntity;
use Shared\Domain\Upload\UploadEntityRepository;
use Shared\Domain\Upload\UploadService;
use Shared\Service\Storage\EntityStorageService;
use Shared\Service\Storage\ThumbnailStorageService;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Webmozart\Assert\Assert;

use function pathinfo;

use const PATHINFO_EXTENSION;

readonly class EntityUploadStorer
{
    public function __construct(
        private UploadService $uploadService,
        #[Target('documentStorage')]
        private FilesystemOperator $documentStorage,
        #[Target('assetsStorage')]
        private FilesystemOperator $assetsStorage,
        private EntityStorageService $entityStorageService,
        private StreamFactoryInterface $streamFactory,
        private StreamHasher $streamHasher,
        private UploadEntityRepository $uploadEntityRepository,
        private AssetsNamer $assetsNamer,
        private ThumbnailStorageService $thumbnailStorage,
    ) {
    }

    public function storeUploadForEntity(
        UploadEntity $uploadEntity,
        EntityWithFileInfo $targetEntity,
    ): void {
        $previousPath = null;
        if ($targetEntity->getFileInfo()->isUploaded()) {
            $previousPath = $targetEntity->getFileInfo()->getPath();
            $this->thumbnailStorage->deleteAllThumbsForEntity($targetEntity);
        }

        $filePath = $this->entityStorageService->generateEntityPath($targetEntity, $uploadEntity->getFilename());

        $this->doStore($this->documentStorage, $filePath, $uploadEntity, $targetEntity);

        if ($previousPath !== null && $previousPath !== $filePath) {
            $this->documentStorage->delete($previousPath);
        }
    }

    public function storeUploadForEntityWithSourceTypeAndName(
        EntityWithFileInfo $targetEntity,
        string $uploadId,
    ): void {
        $uploadEntity = $this->uploadEntityRepository->findOneBy(['uploadId' => $uploadId]);
        if (! $uploadEntity instanceof UploadEntity) {
            throw UploadException::forEntityNotFoundByUploadId($uploadId);
        }

        $this->storeUploadForEntity($uploadEntity, $targetEntity);

        $targetEntity->getFileInfo()->setSourceType(SourceType::fromMimeType($uploadEntity->getMimeType()));

        $targetEntity->getFileInfo()->setName($uploadEntity->getFilename());
    }

    public function storeDepartmentAssetForEntity(UploadEntity $uploadEntity, Department $targetEntity): void
    {
        $filename = $uploadEntity->getFilename();
        Assert::string($filename);

        $filePath = $this->assetsNamer->getDepartmentLogo($targetEntity, pathinfo($filename, PATHINFO_EXTENSION));

        $this->doStore($this->assetsStorage, $filePath, $uploadEntity, $targetEntity);

        $targetEntity->getFileInfo()->setName($uploadEntity->getFilename());
    }

    private function doStore(
        FilesystemOperator $storage,
        string $filePath,
        UploadEntity $uploadEntity,
        EntityWithFileInfo $targetEntity,
    ): void {
        $this->uploadService->moveUploadToStorage($uploadEntity, $storage, $filePath);

        $size = $uploadEntity->getSize();
        Assert::notNull($size);

        $targetEntity->getFileInfo()->setMimetype($uploadEntity->getMimetype());
        $targetEntity->getFileInfo()->setSize($size);
        $targetEntity->getFileInfo()->setPath($filePath);
        $targetEntity->getFileInfo()->setUploaded(true);
        $targetEntity->getFileInfo()->setPageCount(null);
        $targetEntity->getFileInfo()->setHash($this->calculateHash($storage, $filePath));
    }

    private function calculateHash(FilesystemOperator $storage, string $filePath): string
    {
        $stream = $this->streamFactory->createStreamFromResource($storage->readStream($filePath));

        try {
            return $this->streamHasher->hash($stream);
        } finally {
            $stream->close();
        }
    }
}
