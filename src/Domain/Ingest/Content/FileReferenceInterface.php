<?php

declare(strict_types=1);

namespace Shared\Domain\Ingest\Content;

use Psr\Http\Message\StreamInterface;

interface FileReferenceInterface
{
    public function getStream(): StreamInterface;
}
