<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Inventory\Generator;

use Doctrine\ORM\EntityManagerInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inquiry\InquiryInventory;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inventory\Inventory;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Publication\FileInfo;
use Shared\Domain\Publication\SourceType;
use Shared\Domain\Upload\FileType\FileExtension;
use Shared\Exception\InventoryGeneratorException;
use Shared\Service\Inventory\Generator\GeneratedInventoryFile;
use Shared\Service\Inventory\Generator\InventoryStorageReplacer;
use Shared\Service\Storage\EntityStorageService;
use Shared\Tests\Unit\UnitTestCase;
use SplFileInfo;

class InventoryStorageReplacerTest extends UnitTestCase
{
    #[DataProvider('inventoryEntities')]
    public function testStoresNewInventoryAndDeletesPreviousFile(EntityWithFileInfo $inventory): void
    {
        $entityManager = Mockery::mock(EntityManagerInterface::class);
        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $replacer = new InventoryStorageReplacer($entityManager, $entityStorageService);
        $previousFileInfo = $this->setPreviousFileInfo($inventory);
        $generatedFile = $this->generatedFile();
        $entityManager->expects('persist')->with($inventory);

        // The previous file can only be deleted after the new inventory is stored.
        $entityStorageService
            ->expects('storeEntity')
            ->with($generatedFile->getFile(), $inventory)
            ->andReturnTrue()
            ->ordered();
        $entityStorageService
            ->expects('deleteStoredFile')
            ->with($previousFileInfo)
            ->andReturnTrue()
            ->ordered();

        $replacer->replace($inventory, 'foo-bar', $generatedFile);

        self::assertNotSame($previousFileInfo, $inventory->getFileInfo());
        self::assertSame('foo-bar.csv', $inventory->getFileInfo()->getName());
        self::assertSame(FileExtension::CSV->value, $inventory->getFileInfo()->getType());
        self::assertSame(SourceType::SPREADSHEET, $inventory->getFileInfo()->getSourceType());
    }

    public function testRestoresPreviousInventoryWhenStorageReturnsFalse(): void
    {
        $entityManager = Mockery::mock(EntityManagerInterface::class);
        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $previousFileInfo = $this->previousFileInfo();
        $inventory = $this->inventoryWithRollbackExpectation($previousFileInfo);
        $replacer = new InventoryStorageReplacer($entityManager, $entityStorageService);
        $generatedFile = $this->generatedFile();
        $entityManager->expects('persist')->with($inventory);
        $entityStorageService
            ->expects('storeEntity')
            ->with($generatedFile->getFile(), $inventory)
            ->andReturnFalse();

        $this->expectException(InventoryGeneratorException::class);
        $this->expectExceptionMessageIs('Could not store the inventory spreadsheet.');

        $replacer->replace($inventory, 'foo-bar', $generatedFile);
    }

    public function testRestoresPreviousInventoryWhenStorageThrows(): void
    {
        $entityManager = Mockery::mock(EntityManagerInterface::class);
        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $previousFileInfo = $this->previousFileInfo();
        $inventory = $this->inventoryWithRollbackExpectation($previousFileInfo);
        $replacer = new InventoryStorageReplacer($entityManager, $entityStorageService);
        $generatedFile = $this->generatedFile();
        $entityManager->expects('persist')->with($inventory);
        $storageException = new RuntimeException('Storage failed.');
        $entityStorageService
            ->expects('storeEntity')
            ->with($generatedFile->getFile(), $inventory)
            ->andThrow($storageException);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Storage failed.');

        $replacer->replace($inventory, 'foo-bar', $generatedFile);
    }

    #[DataProvider('inventoryEntities')]
    public function testKeepsNewInventoryWhenDeletingPreviousFileFails(EntityWithFileInfo $inventory): void
    {
        $entityManager = Mockery::mock(EntityManagerInterface::class);
        $entityStorageService = Mockery::mock(EntityStorageService::class);
        $replacer = new InventoryStorageReplacer($entityManager, $entityStorageService);
        $previousFileInfo = $this->setPreviousFileInfo($inventory);
        $generatedFile = $this->generatedFile();
        $entityManager->expects('persist')->with($inventory);

        $entityStorageService
            ->expects('storeEntity')
            ->with($generatedFile->getFile(), $inventory)
            ->andReturnTrue()
            ->ordered();
        $entityStorageService
            ->expects('deleteStoredFile')
            ->with($previousFileInfo)
            ->andReturnFalse()
            ->ordered();

        $replacer->replace($inventory, 'foo-bar', $generatedFile);

        self::assertNotSame($previousFileInfo, $inventory->getFileInfo());
    }

    /**
     * @return array<string, array{EntityWithFileInfo}>
     */
    public static function inventoryEntities(): array
    {
        return [
            'dossier inventory' => [new Inventory()],
            'inquiry inventory' => [new InquiryInventory()],
        ];
    }

    private function generatedFile(): GeneratedInventoryFile
    {
        return new GeneratedInventoryFile(
            new SplFileInfo(__FILE__),
            FileExtension::CSV,
        );
    }

    private function setPreviousFileInfo(EntityWithFileInfo $inventory): FileInfo
    {
        $previousFileInfo = $this->previousFileInfo();
        $inventory->setFileInfo($previousFileInfo);

        return $previousFileInfo;
    }

    private function previousFileInfo(): FileInfo
    {
        return new FileInfo()
            ->setPath('/previous/inventory.csv')
            ->setUploaded(true);
    }

    private function inventoryWithRollbackExpectation(FileInfo $previousFileInfo): EntityWithFileInfo
    {
        $inventory = Mockery::mock(EntityWithFileInfo::class);
        $inventory->expects('getFileInfo')->andReturn($previousFileInfo);
        $inventory
            ->expects('setFileInfo')
            ->with(Mockery::on(
                static fn (FileInfo $fileInfo): bool => $fileInfo !== $previousFileInfo,
            ))
            ->once()
            ->andReturnSelf();
        $inventory
            ->expects('setFileInfo')
            ->with(Mockery::on(
                static fn (FileInfo $fileInfo): bool => $fileInfo === $previousFileInfo,
            ))
            ->once()
            ->andReturnSelf();

        return $inventory;
    }
}
