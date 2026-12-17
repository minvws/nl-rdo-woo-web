<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Generator;

use Shared\Service\Inventory\Generator\DataProvider\InventoryDataProviderInterface;

readonly class InventoryGenerator
{
    public function __construct(
        private InventoryFileGenerator $fileGenerator,
        private InventoryStorageReplacer $storageReplacer,
    ) {
    }

    public function generate(InventoryDataProviderInterface $dataProvider): void
    {
        $generatedFile = $this->fileGenerator->generate($dataProvider);

        try {
            $this->storageReplacer->replace(
                $dataProvider->getInventoryEntity(),
                $dataProvider->getFilename(),
                $generatedFile,
            );
        } finally {
            $this->fileGenerator->cleanup($generatedFile);
        }
    }
}
