<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Generator;

use Doctrine\ORM\EntityManagerInterface;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Publication\FileInfo;
use Shared\Domain\Publication\SourceType;
use Shared\Exception\InventoryGeneratorException;
use Shared\Service\Storage\EntityStorageService;
use Throwable;

use function sprintf;

readonly class InventoryStorageReplacer
{
    public function __construct(
        private EntityManagerInterface $doctrine,
        private EntityStorageService $entityStorageService,
    ) {
    }

    public function replace(
        EntityWithFileInfo $inventoryEntity,
        string $filename,
        GeneratedInventoryFile $generatedFile,
    ): void {
        $previousFileInfo = $inventoryEntity->getFileInfo();

        try {
            $this->persistInventory($inventoryEntity, $filename, $generatedFile);

            if (! $this->entityStorageService->storeEntity($generatedFile->getFile(), $inventoryEntity)) {
                throw new InventoryGeneratorException('Could not store the inventory spreadsheet.');
            }
        } catch (Throwable $exception) {
            $inventoryEntity->setFileInfo($previousFileInfo);

            throw $exception;
        }

        $this->entityStorageService->deleteStoredFile($previousFileInfo);
    }

    private function persistInventory(
        EntityWithFileInfo $inventoryEntity,
        string $filename,
        GeneratedInventoryFile $generatedFile,
    ): void {
        $fileInfo = new FileInfo();
        $fileInfo->setSourceType(SourceType::SPREADSHEET);
        $fileInfo->setType($generatedFile->getExtension()->value);
        $fileInfo->setName(sprintf('%s.%s', $filename, $generatedFile->getExtension()->value));
        $inventoryEntity->setFileInfo($fileInfo);

        $this->doctrine->persist($inventoryEntity);
    }
}
