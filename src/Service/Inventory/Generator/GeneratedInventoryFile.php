<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Generator;

use Shared\Domain\Upload\FileType\FileExtension;
use SplFileInfo;

final readonly class GeneratedInventoryFile
{
    public function __construct(
        private SplFileInfo $file,
        private FileExtension $extension,
    ) {
    }

    public function getFile(): SplFileInfo
    {
        return $this->file;
    }

    public function getExtension(): FileExtension
    {
        return $this->extension;
    }
}
