<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Stream;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use Mockery;
use org\bovigo\vfs\vfsStream;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Shared\Domain\Stream\StreamFactory;
use Shared\Domain\Stream\StreamHasher;
use Shared\Domain\Stream\UnreliableStreamHashException;
use Shared\Tests\Unit\UnitTestCase;

use function hash;

final class StreamHasherTest extends UnitTestCase
{
    private StreamFactory $streamFactory;
    private StreamHasher $streamHasher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->streamFactory = new StreamFactory(new HttpFactory());
        $this->streamHasher = new StreamHasher($this->streamFactory);
    }

    public function testHashSeekableStreamAndRestorePosition(): void
    {
        $content = 'hash the complete stream';
        $stream = Utils::streamFor($content);
        $stream->read(5);
        $position = $stream->tell();

        $result = $this->streamHasher->hash($stream);

        self::assertSame(hash('sha256', $content), $result);
        self::assertSame($position, $stream->tell());
    }

    public function testHashNonSeekableStreamWithoutClosingIt(): void
    {
        $content = 'hash the non-seekable stream';
        $stream = new NoSeekStream(Utils::streamFor($content));

        $result = $this->streamHasher->hash($stream);

        self::assertSame(hash('sha256', $content), $result);
        self::assertTrue($stream->isReadable());
        self::assertTrue($stream->eof());
        $stream->close();
    }

    public function testHashRejectsPartiallyConsumedNonSeekableStream(): void
    {
        $stream = new NoSeekStream(Utils::streamFor('partially consumed'));
        $stream->read(1);

        $this->expectException(UnreliableStreamHashException::class);

        $this->streamHasher->hash($stream);
    }

    public function testHashRejectsUnreadableStream(): void
    {
        vfsStream::setup('stream-hasher-unreadable', null, ['file.txt' => '']);
        $stream = $this->streamFactory->createStreamFromFile(vfsStream::url('stream-hasher-unreadable/file.txt'), 'wb');

        $this->expectException(UnreliableStreamHashException::class);

        try {
            $this->streamHasher->hash($stream);
        } finally {
            $stream->close();
        }
    }

    public function testHashRejectsStalledRead(): void
    {
        $stream = Mockery::mock(StreamInterface::class);
        $stream->expects('isReadable')->once()->andReturnTrue();
        $stream->expects('tell')->once()->andReturn(0);
        $stream->expects('isSeekable')->once()->andReturnFalse();
        $stream->expects('eof')->twice()->andReturn(false, false);
        $stream->expects('read')->once()->with(65_536)->andReturn('');

        $this->expectException(UnreliableStreamHashException::class);

        $this->streamHasher->hash($stream);
    }

    public function testHashRejectsSizeMismatch(): void
    {
        $stream = Mockery::mock(StreamInterface::class);
        $stream->expects('isReadable')->once()->andReturnTrue();
        $stream->expects('tell')->once()->andReturn(0);
        $stream->expects('isSeekable')->once()->andReturnFalse();
        $stream->expects('eof')->twice()->andReturn(false, true);
        $stream->expects('read')->once()->with(65_536)->andReturn('abc');
        $stream->expects('getSize')->once()->andReturn(4);

        $this->expectException(UnreliableStreamHashException::class);

        $this->streamHasher->hash($stream);
    }

    public function testHashWrapsTellFailure(): void
    {
        $stream = Mockery::mock(StreamInterface::class);
        $stream->expects('isReadable')->once()->andReturnTrue();
        $stream->expects('tell')->once()->andThrow(new RuntimeException('position unavailable'));

        $this->expectException(UnreliableStreamHashException::class);

        $this->streamHasher->hash($stream);
    }

    public function testHashFile(): void
    {
        $content = 'hash a file';
        vfsStream::setup('stream-hasher-file', null, ['file.txt' => $content]);

        $result = $this->streamHasher->hashFile(vfsStream::url('stream-hasher-file/file.txt'));

        self::assertSame(hash('sha256', $content), $result);
    }

    public function testHashFileThrowsWhenFileCannotBeOpened(): void
    {
        vfsStream::setup('stream-hasher-missing');

        $this->expectException(UnreliableStreamHashException::class);

        $this->streamHasher->hashFile(vfsStream::url('stream-hasher-missing/missing.txt'));
    }
}
