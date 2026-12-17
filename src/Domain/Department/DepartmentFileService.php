<?php

declare(strict_types=1);

namespace Shared\Domain\Department;

use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToReadFile;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Shared\Domain\Department\Exception\DepartmentAssetNotFound;
use Shared\Domain\Publication\EntityWithFileInfo;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Webmozart\Assert\Assert;

final readonly class DepartmentFileService
{
    public function __construct(
        #[Target('assetsStorage')]
        private FilesystemOperator $assetsStorage,
        private EntityManagerInterface $doctrine,
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function removeDepartmentLogo(Department $department): void
    {
        if (! $department->getFileInfo()->isUploaded()) {
            return;
        }

        $path = $department->getFileInfo()->getPath();
        Assert::string($path);

        $this->assetsStorage->delete($path);

        $this->unsetFileInfo($department);
        $this->doctrine->persist($department);
        $this->doctrine->flush();
    }

    public function getLogoAsStream(Department $department): StreamInterface
    {
        $fileInfo = $department->getFileInfo();
        if (! $fileInfo->isUploaded()) {
            throw DepartmentAssetNotFound::noLogoFound($department);
        }

        $fullPath = $department->getFileInfo()->getPath();
        Assert::string($fullPath);

        try {
            $stream = $this->assetsStorage->readStream($fullPath);
        } catch (UnableToReadFile $e) {
            throw DepartmentAssetNotFound::noLogoFound($department, $e);
        }

        return $this->streamFactory->createStreamFromResource($stream);
    }

    private function unsetFileInfo(EntityWithFileInfo $entity): void
    {
        $fileInfo = $entity->getFileInfo();
        $fileInfo->setName(null);
        $fileInfo->setSize(0);
        $fileInfo->setType(null);
        $fileInfo->removeFileProperties();
    }
}
