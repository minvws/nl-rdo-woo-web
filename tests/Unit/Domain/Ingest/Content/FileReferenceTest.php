<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Ingest\Content;

use GuzzleHttp\Psr7\HttpFactory;
use Shared\Domain\Ingest\Content\ContentExtractException;
use Shared\Domain\Ingest\Content\ContentExtractOptions;
use Shared\Domain\Ingest\Content\FileReference;
use Shared\Domain\Stream\StreamFactory;
use Shared\Tests\Unit\UnitTestCase;

final class FileReferenceTest extends UnitTestCase
{
    public function testGetStream(): void
    {
        $fileContents = $this->getFaker()->sentence();
        $streamFactory = new StreamFactory(new HttpFactory());

        $fileReference = FileReference::forContentExtractOptions(
            ContentExtractOptions::create()->withFileContents($fileContents),
            $streamFactory,
        );

        self::assertSame($fileContents, $fileReference->getStream()->getContents());
    }

    public function testForContentExtractOptionsThrowsWithoutFileContents(): void
    {
        $this->expectExceptionObject(ContentExtractException::forNoFileContentsInContentExtractOptions());

        FileReference::forContentExtractOptions(
            ContentExtractOptions::create(),
            new StreamFactory(new HttpFactory()),
        );
    }
}
