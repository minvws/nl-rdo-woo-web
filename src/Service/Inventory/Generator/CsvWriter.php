<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Generator;

use Shared\Domain\Upload\FileType\FileExtension;
use Shared\Exception\InventoryGeneratorException;

use function fclose;
use function fopen;
use function fputcsv;
use function implode;
use function is_array;

class CsvWriter implements InventoryWriterInterface
{
    /**
     * @var false|resource|closed-resource
     */
    private $filePointer = false;

    public function open(string $filename): void
    {
        $this->filePointer = fopen($filename, 'w');
        if (! $this->filePointer) {
            throw new InventoryGeneratorException('Could not open temporary file for inventory.');
        }
    }

    public function addHeaders(string ...$headers): void
    {
        // No difference with a 'normal' row so forward the call
        $this->addRow(...$headers);
    }

    /**
     * @param array<array-key, string>|string ...$cells
     */
    public function addRow(mixed ...$cells): void
    {
        if (! $this->filePointer) {
            throw new InventoryGeneratorException('Cannot write to file');
        }

        $values = [];
        foreach ($cells as $value) {
            if (is_array($value)) {
                $values[] = implode(' ', $value);
            } else {
                $values[] = $value;
            }
        }

        fputcsv($this->filePointer, $values, escape: '\\');
    }

    public function close(): void
    {
        if (! $this->filePointer) {
            throw new InventoryGeneratorException('Cannot close file');
        }

        fclose($this->filePointer);
    }

    public function getFileExtension(): FileExtension
    {
        return FileExtension::CSV;
    }
}
