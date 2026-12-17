<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\S3;

use GuzzleHttp\Psr7\HttpFactory;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use org\bovigo\vfs\vfsStreamFile;
use Override;
use RuntimeException;
use Shared\Domain\S3\S3StreamFactory;
use Shared\Domain\S3\StreamMode;
use Shared\Domain\Stream\StreamFactory;
use Shared\Tests\Unit\UnitTestCase;

use function stream_get_wrappers;
use function stream_wrapper_register;
use function stream_wrapper_unregister;

final class S3StreamFactoryTest extends UnitTestCase
{
    private S3StreamFactory $s3StreamFactory;
    private vfsStreamDirectory $bucketRoot;
    private vfsStreamFile $file;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->bucketRoot = vfsStream::setup('bucket');
        $this->file = vfsStream::newFile('key')->withContent('contents')->at($this->bucketRoot);
        self::assertNotContains('s3', stream_get_wrappers());
        self::assertTrue(stream_wrapper_register('s3', S3StreamFactoryTestStreamWrapper::class));

        S3StreamFactoryTestStreamWrapper::$openedPath = null;
        S3StreamFactoryTestStreamWrapper::$openedMode = null;
        S3StreamFactoryTestStreamWrapper::$failOpen = false;

        $this->s3StreamFactory = new S3StreamFactory(new StreamFactory(new HttpFactory()));
    }

    #[Override]
    protected function tearDown(): void
    {
        stream_wrapper_unregister('s3');

        parent::tearDown();
    }

    public function testCreateReadOnlyStream(): void
    {
        $stream = $this->s3StreamFactory->createReadOnlyStream('bucket', 'key');

        self::assertSame('contents', $stream->getContents());
        self::assertSame('s3://bucket/key', S3StreamFactoryTestStreamWrapper::$openedPath);
        self::assertSame(StreamMode::READ_ONLY->value, S3StreamFactoryTestStreamWrapper::$openedMode);

        $stream->close();
    }

    public function testCreateWriteOnlyStream(): void
    {
        $stream = $this->s3StreamFactory->createWriteOnlyStream('bucket', 'key');
        $stream->write('new content');
        $stream->close();

        self::assertSame('new content', $this->file->getContent());
        self::assertSame('s3://bucket/key', S3StreamFactoryTestStreamWrapper::$openedPath);
        self::assertSame(StreamMode::WRITE_ONLY->value, S3StreamFactoryTestStreamWrapper::$openedMode);
    }

    public function testCreateReadOnlyStreamThrowsWhenS3StreamCannotBeOpened(): void
    {
        S3StreamFactoryTestStreamWrapper::$failOpen = true;

        $this->expectException(RuntimeException::class);

        $this->s3StreamFactory->createReadOnlyStream('bucket', 'key');
    }
}
