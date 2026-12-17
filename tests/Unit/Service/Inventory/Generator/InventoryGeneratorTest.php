<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Inventory\Generator;

use Mockery;
use RuntimeException;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inventory\Inventory;
use Shared\Domain\Upload\FileType\FileExtension;
use Shared\Service\Inventory\Generator\DataProvider\InventoryDataProviderInterface;
use Shared\Service\Inventory\Generator\GeneratedInventoryFile;
use Shared\Service\Inventory\Generator\InventoryFileGenerator;
use Shared\Service\Inventory\Generator\InventoryGenerator;
use Shared\Service\Inventory\Generator\InventoryStorageReplacer;
use Shared\Tests\Unit\UnitTestCase;
use SplFileInfo;

class InventoryGeneratorTest extends UnitTestCase
{
    public function testGeneratesAndStoresTheInventory(): void
    {
        $fileGenerator = Mockery::mock(InventoryFileGenerator::class);
        $storageReplacer = Mockery::mock(InventoryStorageReplacer::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $inventoryGenerator = new InventoryGenerator($fileGenerator, $storageReplacer);
        $inventory = new Inventory();
        $generatedFile = new GeneratedInventoryFile(
            new SplFileInfo('inventory.csv'),
            FileExtension::CSV,
        );

        $fileGenerator
            ->expects('generate')
            ->with($dataProvider)
            ->andReturn($generatedFile);
        $fileGenerator->expects('cleanup')->with($generatedFile);
        $dataProvider->expects('getInventoryEntity')->andReturn($inventory);
        $dataProvider->expects('getFilename')->andReturn('foo-bar');
        $storageReplacer
            ->expects('replace')
            ->with($inventory, 'foo-bar', $generatedFile);

        $inventoryGenerator->generate($dataProvider);
    }

    public function testCleansUpTheGeneratedFileWhenStorageReplacementFails(): void
    {
        $fileGenerator = Mockery::mock(InventoryFileGenerator::class);
        $storageReplacer = Mockery::mock(InventoryStorageReplacer::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $inventoryGenerator = new InventoryGenerator($fileGenerator, $storageReplacer);
        $inventory = new Inventory();
        $generatedFile = new GeneratedInventoryFile(
            new SplFileInfo('inventory.csv'),
            FileExtension::CSV,
        );
        $storageException = new RuntimeException('Storage failed.');

        $fileGenerator
            ->expects('generate')
            ->with($dataProvider)
            ->andReturn($generatedFile);
        $fileGenerator->expects('cleanup')->with($generatedFile);
        $dataProvider->expects('getInventoryEntity')->andReturn($inventory);
        $dataProvider->expects('getFilename')->andReturn('foo-bar');
        $storageReplacer
            ->expects('replace')
            ->with($inventory, 'foo-bar', $generatedFile)
            ->andThrow($storageException);

        $this->expectExceptionObject($storageException);

        $inventoryGenerator->generate($dataProvider);
    }
}
