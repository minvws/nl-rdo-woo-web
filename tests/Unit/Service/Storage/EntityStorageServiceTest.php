<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Storage;

use Doctrine\ORM\EntityManagerInterface;
use GuzzleHttp\Psr7\HttpFactory;
use Mockery;
use Mockery\MockInterface;
use org\bovigo\vfs\vfsStream;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Domain\Publication\FileInfo;
use Shared\Domain\Stream\StreamFactory;
use Shared\Domain\Stream\StreamHasher;
use Shared\Service\Storage\EntityStorageService;
use Shared\Service\Storage\LocalFilesystem;
use Shared\Service\Storage\RemoteFilesystem;
use Shared\Service\Storage\StorageRootPathGenerator;
use Shared\Tests\Unit\UnitTestCase;
use SplFileInfo;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Webmozart\Assert\Assert;

use function basename;
use function dirname;
use function fopen;
use function sprintf;

class EntityStorageServiceTest extends UnitTestCase
{
    private RemoteFilesystem&MockInterface $remoteFilesystem;
    private LocalFilesystem&MockInterface $localFilesystem;
    private LoggerInterface&MockInterface $logger;
    private StorageRootPathGenerator&MockInterface $rootPathGenerator;
    private EntityManagerInterface&MockInterface $doctrine;
    private StreamHasher&MockInterface $streamHasher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->remoteFilesystem = Mockery::mock(RemoteFilesystem::class);
        $this->localFilesystem = Mockery::mock(LocalFilesystem::class);
        $this->logger = Mockery::mock(LoggerInterface::class);
        $this->rootPathGenerator = Mockery::mock(StorageRootPathGenerator::class);
        $this->doctrine = Mockery::mock(EntityManagerInterface::class);
        $this->streamHasher = Mockery::mock(StreamHasher::class);
    }

    public function testStore(): void
    {
        $splFileInfo = Mockery::mock(SplFileInfo::class);
        $splFileInfo->expects('getPathname')->andReturn($pathName = 'pathName');

        $this->localFilesystem
            ->expects('createStream')
            ->with($pathName, 'r')
            ->andReturn($stream = $this->getTempResource());

        $this->remoteFilesystem
            ->expects('writeStream')
            ->with($remotePath = 'remotePath', $stream)
            ->andReturnTrue();

        $result = $this->getStorageService()->store($splFileInfo, $remotePath);

        $this->assertTrue($result);
    }

    public function testFailedStore(): void
    {
        $splFileInfo = Mockery::mock(SplFileInfo::class);
        $splFileInfo->expects('getPathname')->andReturn($pathName = 'pathName');

        $this->localFilesystem
            ->expects('createStream')
            ->with($pathName, 'r')
            ->andReturnFalse();

        $this->remoteFilesystem->expects('writeStream')->never();

        $result = $this->getStorageService()->store($splFileInfo, 'remotePath');

        $this->assertFalse($result);
    }

    public function testRetrieveResourceEntityReturnsStream(): void
    {
        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getPath')->andReturn('aPath/myFilename.pdf');

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $this->rootPathGenerator
            ->expects('__invoke')
            ->with($entity)
            ->andReturn('rootPath');

        $remotePath = 'rootPath/myFilename.pdf';

        $this->remoteFilesystem
            ->expects('readStream')
            ->with($remotePath)
            ->andReturn($stream = new StreamFactory(new HttpFactory())->createStream('file contents'));

        $result = $this->getStorageService()->retrieveResourceEntity($entity);

        self::assertInstanceOf(StreamInterface::class, $result);
        $this->assertSame($stream, $result);
        self::assertSame('file contents', $result->getContents());
    }

    public function testRetrieveResourceEntityReturnsNullWhenFileCannotBeRead(): void
    {
        $entity = $this->expectReadStreamFor('rootPath/myFilename.pdf');

        $this->remoteFilesystem
            ->expects('readStream')
            ->with('rootPath/myFilename.pdf')
            ->andReturnNull();

        self::assertNull($this->getStorageService()->retrieveResourceEntity($entity));
    }

    public function testStoreEntity(): void
    {
        $root = vfsStream::setup();
        vfsStream::create(['someDir' => ['clientName.pdf' => '']], $root);

        $splFileInfo = Mockery::mock(UploadedFile::class);
        $splFileInfo->expects('getClientOriginalName')->andReturn('clientName.pdf');
        $splFileInfo->expects('getPathname')->times(3)->andReturn($pathName = 'vfs://root/someDir/clientName.pdf');
        $splFileInfo->expects('getSize')->andReturn($size = 123);
        $this->streamHasher
            ->expects('hashFile')
            ->with($pathName)
            ->andReturn('e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855');

        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('setPath')->with($remotePath = 'vfs://root/remotePath/clientName.pdf');
        $fileInfo->expects('setSize')->with($size);
        $fileInfo->expects('setMimetype')->with('application/x-empty');
        $fileInfo->expects('setHash')->with('e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855');
        $fileInfo->expects('setUploaded')->with(true);
        $fileInfo->expects('setPageCount')->with(null);

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->times(2)->andReturn($fileInfo);

        $this->doctrine->expects('persist')->times(2)->with($entity);
        $this->doctrine->expects('flush');

        $this->rootPathGenerator
            ->expects('__invoke')
            ->with($entity)
            ->andReturn('vfs://root/remotePath');

        $this->localFilesystem
            ->expects('createStream')
            ->with($pathName, 'r')
            ->andReturn($stream = $this->getTempResource());

        $this->remoteFilesystem
            ->expects('writeStream')
            ->with($remotePath, $stream)
            ->andReturnTrue();

        $result = $this->getStorageService()->storeEntity($splFileInfo, $entity);

        $this->assertTrue($result);
    }

    public function testFailedStoreEntity(): void
    {
        $splFileInfo = Mockery::mock(UploadedFile::class);
        $splFileInfo->expects('getClientOriginalName')->andReturn('clientName.pdf');
        $splFileInfo->expects('getPathname')->andReturn($pathName = 'vfs://root/someDir/clientName.pdf');

        $entity = Mockery::mock(EntityWithFileInfo::class);

        $this->rootPathGenerator
            ->expects('__invoke')
            ->with($entity)
            ->andReturn('vfs://root/remotePath');

        $this->localFilesystem
            ->expects('createStream')
            ->with($pathName, 'r')
            ->andReturnFalse();

        $result = $this->getStorageService()->storeEntity($splFileInfo, $entity);

        $this->assertFalse($result);
    }

    public function testDownload(): void
    {
        $this->localFilesystem
            ->expects('createTempFile')
            ->andReturn($localPath = 'localPath');

        $this->remoteFilesystem
            ->expects('readStream')
            ->with($remotePath = 'remotePath')
            ->andReturn($remoteStream = new StreamFactory(new HttpFactory())->createStream());

        $this->localFilesystem
            ->expects('createStream')
            ->with($localPath, 'w')
            ->andReturn($localStream = $this->getTempResource());

        $this->localFilesystem
            ->expects('copy')
            ->with(Mockery::type('resource'), $localStream)
            ->andReturnTrue();

        $result = $this->getStorageService()->download($remotePath);

        $this->assertSame($localPath, $result);
    }

    public function testDownloadWhenLocal(): void
    {
        $this->localFilesystem->expects('createTempFile')->never();
        $this->remoteFilesystem->expects('readStream')->never();
        $this->localFilesystem->expects('createStream')->never();
        $this->localFilesystem->expects('copy')->never();

        $expectedResult = sprintf('%s/%s', $documentRoot = 'documentRoot', $remotePath = 'remotePath');

        $result = $this->getStorageService(isLocal: true, documentRoot: $documentRoot)->download($remotePath);

        $this->assertSame($expectedResult, $result);
    }

    public function testDownloadWhenFailingToCreateTempFile(): void
    {
        $this->localFilesystem
            ->expects('createTempFile')
            ->andReturnFalse();

        $this->remoteFilesystem->expects('readStream')->never();
        $this->localFilesystem->expects('createStream')->never();
        $this->localFilesystem->expects('copy')->never();

        $result = $this->getStorageService()->download('remotePath');

        $this->assertFalse($result);
    }

    public function testDownloadWithFailedRetrieval(): void
    {
        $this->localFilesystem
            ->expects('createTempFile')
            ->andReturn($localPath = 'localPath');

        $service = $this->getStorageService();
        $service
            ->expects('retrieve')
            ->with($remotePath = 'remotePath', $localPath)
            ->andReturnFalse();

        $this->localFilesystem
            ->expects('deleteFile')
            ->with($localPath);

        $result = $service->download($remotePath);

        $this->assertFalse($result);
    }

    public function testDownloadEntity(): void
    {
        $fileInfo = Mockery::mock(FileInfo::class);

        $entity = Mockery::mock(EntityWithFileInfo::class);

        $service = $this->getStorageService();
        $service
            ->expects('generateEntityPath')
            ->withSomeOfArgs($entity)
            ->andReturn($remotePath = 'pagePath');
        $service->expects('download')->with($remotePath)->andReturn($localPath = 'localPath');

        $result = $service->downloadEntity($entity);

        $this->assertSame($localPath, $result);
    }

    public function testRemoveDownload(): void
    {
        $this->localFilesystem
            ->expects('deleteFile')
            ->andReturn($localPath = 'localPath');

        $this->getStorageService()->removeDownload($localPath);
    }

    public function testRemoveDownloadWhenLocal(): void
    {
        $this->localFilesystem->expects('deleteFile')->never();

        $this->getStorageService(isLocal: true)->removeDownload('localPath');
    }

    public function testDeleteAllFilesForEntity(): void
    {
        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('isUploaded')->andReturnTrue();

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $service = $this->getStorageService();
        $service
            ->expects('generateEntityPath')
            ->withSomeOfArgs($entity)
            ->andReturn($remotePath = 'pagePath');
        $this->remoteFilesystem->expects('delete')->with($remotePath)->andReturnTrue();

        $result = $service->deleteAllFilesForEntity($entity);

        $this->assertTrue($result);
    }

    public function testDeleteAllFilesForEntityWhenNotUploaded(): void
    {
        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('isUploaded')->andReturnFalse();

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $service = $this->getStorageService();
        $service->expects('generateEntityPath')->never();
        $service->expects('doDeleteAllFilesForEntity')->never();

        $result = $service->deleteAllFilesForEntity($entity);

        $this->assertTrue($result);
    }

    public function testDeleteStoredFileUsesTheProvidedFileInfo(): void
    {
        $fileInfo = new FileInfo()
            ->setPath($remotePath = 'previous/inventory.csv')
            ->setUploaded(true);

        $this->remoteFilesystem->expects('delete')->with($remotePath)->andReturnTrue();

        $result = $this->getStorageService()->deleteStoredFile($fileInfo);

        self::assertTrue($result);
    }

    public function testDeleteStoredFileWhenNotUploaded(): void
    {
        $this->remoteFilesystem->expects('delete')->never();

        $result = $this->getStorageService()->deleteStoredFile(new FileInfo());

        self::assertTrue($result);
    }

    public function testDeleteStoredFileReturnsFalseWhenStorageDeleteFails(): void
    {
        $fileInfo = new FileInfo()
            ->setPath($remotePath = 'previous/inventory.csv')
            ->setUploaded(true);

        $this->remoteFilesystem->expects('delete')->with($remotePath)->andReturnFalse();

        $result = $this->getStorageService()->deleteStoredFile($fileInfo);

        self::assertFalse($result);
    }

    public function testSetHashSuccessFul(): void
    {
        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('setHash')->with($hash = 'test-hash');

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $service = $this->getStorageService();
        $this->streamHasher->expects('hashFile')->with(__FILE__)->andReturn($hash);

        $this->doctrine->expects('persist');
        $this->doctrine->expects('flush');

        $service->setHash($entity, __FILE__);
    }

    public function testSetHashThrowsExceptionWhenFileIsNotReadable(): void
    {
        $entity = Mockery::mock(EntityWithFileInfo::class);
        $this->streamHasher->expects('hashFile')->with('foo/bar.txt')->andThrow(new RuntimeException());
        $service = $this->getStorageService();

        $this->expectException(RuntimeException::class);
        $service->setHash($entity, 'foo/bar.txt');
    }

    public function testCopyEntity(): void
    {
        $sourceRootPath = $this->getFaker()->word();
        $targetRootPath = $this->getFaker()->word();
        $fileName = $this->getFaker()->word();
        $size = $this->getFaker()->randomNumber();
        $hash = $this->getFaker()->sha256();
        $mimetype = $this->getFaker()->word();
        $sourceFileInfo = new FileInfo()
            ->setPath(sprintf('%s/%s', $sourceRootPath, $fileName))
            ->setSize($size)
            ->setHash($hash)
            ->setMimetype($mimetype);

        $targetFileInfo = new FileInfo()
            ->setHash($this->getFaker()->sha256())
            ->setPageCount($this->getFaker()->randomNumber());

        $source = Mockery::mock(EntityWithFileInfo::class);
        $source->expects('getFileInfo')->times(3)->andReturn($sourceFileInfo);

        $target = Mockery::mock(EntityWithFileInfo::class);
        $target->expects('getFileInfo')->times(1)->andReturn($targetFileInfo);

        $storageRootPathGenerator = Mockery::mock(StorageRootPathGenerator::class);
        $storageRootPathGenerator->expects('__invoke')->with($target)->andReturn($targetRootPath);
        $storageRootPathGenerator->expects('__invoke')->with($source)->andReturn($sourceRootPath);

        $remoteFilesystem = Mockery::mock(RemoteFilesystem::class);
        $remoteFilesystem
            ->expects('copy')
            ->with(sprintf('%s/%s', $sourceRootPath, $fileName), sprintf('%s/%s', $targetRootPath, $fileName))
            ->andReturnTrue();

        $entityStorageService = new EntityStorageService(
            $remoteFilesystem,
            Mockery::mock(LocalFilesystem::class),
            Mockery::mock(LoggerInterface::class),
            $storageRootPathGenerator,
            Mockery::mock(EntityManagerInterface::class),
            $this->streamHasher,
        );

        self::assertTrue($entityStorageService->copyEntity($source, $target));
        self::assertSame(sprintf('%s/%s', $targetRootPath, $fileName), $targetFileInfo->getPath());
        self::assertSame($size, $targetFileInfo->getSize());
        self::assertSame($hash, $targetFileInfo->getHash());
        self::assertSame($mimetype, $targetFileInfo->getMimetype());
        self::assertTrue($targetFileInfo->isUploaded());
        self::assertNull($targetFileInfo->getPageCount());
    }

    public function testCopyEntityReturnsFalseWhenCopyFails(): void
    {
        $sourceRootPath = $this->getFaker()->word();
        $targetRootPath = $this->getFaker()->word();
        $fileName = $this->getFaker()->word();

        $sourceFileInfo = new FileInfo()->setPath(sprintf('%s/%s', $sourceRootPath, $fileName));
        $targetFileInfo = new FileInfo();

        $source = Mockery::mock(EntityWithFileInfo::class);
        $source->expects('getFileInfo')->times(2)->andReturn($sourceFileInfo);

        $target = Mockery::mock(EntityWithFileInfo::class);

        $storageRootPathGenerator = Mockery::mock(StorageRootPathGenerator::class);
        $storageRootPathGenerator->expects('__invoke')->with($target)->andReturn($targetRootPath);
        $storageRootPathGenerator->expects('__invoke')->with($source)->andReturn($sourceRootPath);

        $remoteFilesystem = Mockery::mock(RemoteFilesystem::class);
        $remoteFilesystem
            ->expects('copy')
            ->with(sprintf('%s/%s', $sourceRootPath, $fileName), sprintf('%s/%s', $targetRootPath, $fileName))
            ->andReturnFalse();

        $entityStorageService = new EntityStorageService(
            $remoteFilesystem,
            Mockery::mock(LocalFilesystem::class),
            Mockery::mock(LoggerInterface::class),
            $storageRootPathGenerator,
            Mockery::mock(EntityManagerInterface::class),
            $this->streamHasher,
        );

        self::assertFalse($entityStorageService->copyEntity($source, $target));
        self::assertFalse($targetFileInfo->isUploaded());
    }

    private function getStorageService(
        bool $isLocal = false,
        string $documentRoot = 'documentRoot',
    ): EntityStorageService&MockInterface {
        return Mockery::mock(EntityStorageService::class, [
            $this->remoteFilesystem,
            $this->localFilesystem,
            $this->logger,
            $this->rootPathGenerator,
            $this->doctrine,
            $this->streamHasher,
            $isLocal,
            $documentRoot,
        ])
            ->shouldAllowMockingProtectedMethods()
            ->makePartial();
    }

    private function expectReadStreamFor(string $remotePath): EntityWithFileInfo&MockInterface
    {
        $fileInfo = Mockery::mock(FileInfo::class);
        $fileInfo->expects('getPath')->andReturn('aPath/' . basename($remotePath));

        $entity = Mockery::mock(EntityWithFileInfo::class);
        $entity->expects('getFileInfo')->andReturn($fileInfo);

        $this->rootPathGenerator
            ->expects('__invoke')
            ->with($entity)
            ->andReturn(dirname($remotePath));

        return $entity;
    }

    /**
     * @return resource
     */
    private function getTempResource()
    {
        $result = fopen('php://memory', 'r');

        Assert::resource($result, 'stream', 'The resource should be a stream');

        return $result;
    }
}
