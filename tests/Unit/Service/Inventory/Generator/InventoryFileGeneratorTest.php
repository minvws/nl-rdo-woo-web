<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Inventory\Generator;

use Doctrine\Common\Collections\ArrayCollection;
use Mockery;
use RuntimeException;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Domain\Upload\FileType\FileExtension;
use Shared\Exception\InventoryGeneratorException;
use Shared\Service\Inventory\Generator\DataProvider\InventoryDataProviderInterface;
use Shared\Service\Inventory\Generator\GeneratedInventoryFile;
use Shared\Service\Inventory\Generator\InventoryDocumentMapper;
use Shared\Service\Inventory\Generator\InventoryDocumentUrlStrategyInterface;
use Shared\Service\Inventory\Generator\InventoryFileGenerator;
use Shared\Service\Inventory\Generator\InventoryWriterInterface;
use Shared\Service\Storage\LocalFilesystem;
use Shared\Tests\Unit\UnitTestCase;
use SplFileInfo;

class InventoryFileGeneratorTest extends UnitTestCase
{
    public function testWritesTheInventoryFile(): void
    {
        $writer = Mockery::mock(InventoryWriterInterface::class);
        $documentMapper = Mockery::mock(InventoryDocumentMapper::class);
        $urlStrategy = Mockery::mock(InventoryDocumentUrlStrategyInterface::class);
        $localFilesystem = Mockery::mock(LocalFilesystem::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $generator = new InventoryFileGenerator($writer, $documentMapper, $localFilesystem);
        $document = Mockery::mock(Document::class);
        $dossier = Mockery::mock(WooDecision::class);
        $tmpFilename = '/tmp/inventory.csv';
        $documentMapper
            ->expects('map')
            ->with($document, $dossier, $urlStrategy)
            ->andReturn($documentData = ['foo', 'bar']);

        $localFilesystem->expects('createTempFile')->andReturn($tmpFilename);
        $writer->expects('open')->with(Mockery::type('string'));
        $writer
            ->expects('addHeaders')
            ->with(
                'Document ID',
                'Documentnummer',
                'Bestandsnaam',
                'Beoordeling',
                'Beoordelingsgrond',
                'Toelichting',
                'Publieke link',
                'Locatie document',
                'Opgeschort',
                'Gerelateerd document',
                'Locatie gerelateerd document',
                'Besluitnaam',
                'EmailThreadID',
                'FamilyID',
                'Source Type',
                'Document Date',
            );
        $writer->expects('addRow')->with(...$documentData);
        $writer->expects('close');
        $writer->expects('getFileExtension')->andReturn(FileExtension::CSV);

        $dataProvider->expects('getDocuments')->andReturn(new ArrayCollection([$document]));
        $dataProvider->expects('getDossierForDocument')->with($document)->andReturn($dossier);
        $dataProvider->expects('getDocumentUrlStrategy')->andReturn($urlStrategy);

        $generatedFile = $generator->generate($dataProvider);

        self::assertInstanceOf(GeneratedInventoryFile::class, $generatedFile);
        self::assertSame(FileExtension::CSV, $generatedFile->getExtension());
        self::assertInstanceOf(SplFileInfo::class, $generatedFile->getFile());
        self::assertSame($tmpFilename, $generatedFile->getFile()->getPathname());
    }

    public function testCleansUpTheGeneratedFile(): void
    {
        $writer = Mockery::mock(InventoryWriterInterface::class);
        $documentMapper = Mockery::mock(InventoryDocumentMapper::class);
        $localFilesystem = Mockery::mock(LocalFilesystem::class);
        $generator = new InventoryFileGenerator($writer, $documentMapper, $localFilesystem);
        $generatedFile = new GeneratedInventoryFile(
            new SplFileInfo('/tmp/inventory.csv'),
            FileExtension::CSV,
        );
        $localFilesystem
            ->expects('deleteFile')
            ->with('/tmp/inventory.csv')
            ->andReturnTrue();

        $generator->cleanup($generatedFile);
    }

    public function testThrowsWhenCreatingTheTemporaryFileFails(): void
    {
        $writer = Mockery::mock(InventoryWriterInterface::class);
        $documentMapper = Mockery::mock(InventoryDocumentMapper::class);
        $localFilesystem = Mockery::mock(LocalFilesystem::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $generator = new InventoryFileGenerator($writer, $documentMapper, $localFilesystem);

        $localFilesystem->expects('createTempFile')->andReturnFalse();

        $this->expectException(InventoryGeneratorException::class);
        $this->expectExceptionMessageIs('Could not create temporary file for inventory.');

        $generator->generate($dataProvider);
    }

    public function testCleansUpTheTemporaryFileWhenWritingFails(): void
    {
        $writer = Mockery::mock(InventoryWriterInterface::class);
        $documentMapper = Mockery::mock(InventoryDocumentMapper::class);
        $localFilesystem = Mockery::mock(LocalFilesystem::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $generator = new InventoryFileGenerator($writer, $documentMapper, $localFilesystem);
        $tmpFilename = '/tmp/inventory.csv';
        $writerException = new RuntimeException('Writing failed.');

        $localFilesystem->expects('createTempFile')->andReturn($tmpFilename);
        $writer->expects('open')->with($tmpFilename)->andThrow($writerException);
        $localFilesystem
            ->expects('deleteFile')
            ->with($tmpFilename)
            ->andReturnTrue();

        $this->expectExceptionObject($writerException);

        $generator->generate($dataProvider);
    }

    public function testCleansUpTheTemporaryFileWhenAddingARowFails(): void
    {
        $writer = Mockery::mock(InventoryWriterInterface::class);
        $documentMapper = Mockery::mock(InventoryDocumentMapper::class);
        $urlStrategy = Mockery::mock(InventoryDocumentUrlStrategyInterface::class);
        $localFilesystem = Mockery::mock(LocalFilesystem::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $generator = new InventoryFileGenerator($writer, $documentMapper, $localFilesystem);
        $document = Mockery::mock(Document::class);
        $dossier = Mockery::mock(WooDecision::class);
        $tmpFilename = '/tmp/inventory.csv';
        $writerException = new RuntimeException('Adding row failed.');

        $localFilesystem->expects('createTempFile')->andReturn($tmpFilename);
        $writer->expects('open')->with($tmpFilename);
        $writer->expects('addHeaders')->withAnyArgs();
        $writer->expects('addRow')->with('foo')->andThrow($writerException);
        $localFilesystem->expects('deleteFile')->with($tmpFilename)->andReturnTrue();
        $documentMapper
            ->expects('map')
            ->with($document, $dossier, $urlStrategy)
            ->andReturn(['foo']);
        $dataProvider->expects('getDocuments')->andReturn(new ArrayCollection([$document]));
        $dataProvider->expects('getDossierForDocument')->with($document)->andReturn($dossier);
        $dataProvider->expects('getDocumentUrlStrategy')->andReturn($urlStrategy);

        $this->expectExceptionObject($writerException);

        $generator->generate($dataProvider);
    }

    public function testCleansUpTheTemporaryFileWhenClosingFails(): void
    {
        $writer = Mockery::mock(InventoryWriterInterface::class);
        $documentMapper = Mockery::mock(InventoryDocumentMapper::class);
        $urlStrategy = Mockery::mock(InventoryDocumentUrlStrategyInterface::class);
        $localFilesystem = Mockery::mock(LocalFilesystem::class);
        $dataProvider = Mockery::mock(InventoryDataProviderInterface::class);
        $generator = new InventoryFileGenerator($writer, $documentMapper, $localFilesystem);
        $document = Mockery::mock(Document::class);
        $dossier = Mockery::mock(WooDecision::class);
        $tmpFilename = '/tmp/inventory.csv';
        $writerException = new RuntimeException('Closing failed.');

        $localFilesystem->expects('createTempFile')->andReturn($tmpFilename);
        $writer->expects('open')->with($tmpFilename);
        $writer->expects('addHeaders')->withAnyArgs();
        $writer->expects('addRow')->with('foo');
        $writer->expects('close')->andThrow($writerException);
        $localFilesystem->expects('deleteFile')->with($tmpFilename)->andReturnTrue();
        $documentMapper
            ->expects('map')
            ->with($document, $dossier, $urlStrategy)
            ->andReturn(['foo']);
        $dataProvider->expects('getDocuments')->andReturn(new ArrayCollection([$document]));
        $dataProvider->expects('getDossierForDocument')->with($document)->andReturn($dossier);
        $dataProvider->expects('getDocumentUrlStrategy')->andReturn($urlStrategy);

        $this->expectExceptionObject($writerException);

        $generator->generate($dataProvider);
    }
}
