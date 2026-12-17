<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Generator;

use Shared\Exception\InventoryGeneratorException;
use Shared\Service\Inventory\Generator\DataProvider\InventoryDataProviderInterface;
use Shared\Service\Storage\LocalFilesystem;
use SplFileInfo;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

readonly class InventoryFileGenerator
{
    private const array INVENTORY_HEADERS = [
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
    ];

    public function __construct(
        #[Autowire(service: ExcelWriter::class)]
        private InventoryWriterInterface $writer,
        private InventoryDocumentMapper $documentMapper,
        private LocalFilesystem $localFilesystem,
    ) {
    }

    public function generate(InventoryDataProviderInterface $dataProvider): GeneratedInventoryFile
    {
        $tmpFilename = $this->localFilesystem->createTempFile();
        if ($tmpFilename === false) {
            throw new InventoryGeneratorException('Could not create temporary file for inventory.');
        }

        try {
            $this->writer->open($tmpFilename);
            $this->writer->addHeaders(...self::INVENTORY_HEADERS);

            $urlStrategy = $dataProvider->getDocumentUrlStrategy();
            foreach ($dataProvider->getDocuments() as $document) {
                $dossier = $dataProvider->getDossierForDocument($document);
                $documentData = $this->documentMapper->map($document, $dossier, $urlStrategy);

                $this->writer->addRow(...$documentData);
            }

            $this->writer->close();

            return new GeneratedInventoryFile(
                new SplFileInfo($tmpFilename),
                $this->writer->getFileExtension(),
            );
        } catch (Throwable $exception) {
            $this->localFilesystem->deleteFile($tmpFilename);

            throw $exception;
        }
    }

    public function cleanup(GeneratedInventoryFile $generatedFile): void
    {
        $this->localFilesystem->deleteFile($generatedFile->getFile()->getPathname());
    }
}
