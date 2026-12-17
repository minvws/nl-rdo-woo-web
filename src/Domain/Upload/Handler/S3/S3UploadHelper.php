<?php

declare(strict_types=1);

namespace Shared\Domain\Upload\Handler\S3;

use Aws\S3\S3Client;
use Aws\S3\S3UriParser;
use Psr\Http\Message\StreamInterface;
use Shared\Domain\Upload\StreamUpload;
use Shared\Domain\Upload\UploadRequest;
use Webmozart\Assert\Assert;

use function file_get_contents;
use function sprintf;
use function urldecode;

readonly class S3UploadHelper
{
    public function __construct(
        private S3Client $s3Client,
        private string $bucket,
    ) {
    }

    public function createMultipartUpload(UploadRequest $request): string
    {
        $result = $this->s3Client->createMultipartUpload([
            'Bucket' => $this->bucket,
            'Key' => $request->uploadId,
        ]);

        Assert::true($result->hasKey('UploadId'));

        /** @var string */
        return $result->get('UploadId');
    }

    public function uploadPart(UploadRequest $request, string $s3UploadId): void
    {
        $body = file_get_contents($request->uploadedFile->getRealPath());
        Assert::string($body);

        $this->s3Client->uploadPart([
            'Bucket' => $this->bucket,
            'Key' => $request->uploadId,
            'PartNumber' => $request->chunkIndex + 1,
            'UploadId' => $s3UploadId,
            'Body' => $body,
        ]);
    }

    public function completeMultipartUpload(UploadRequest $request, string $s3UploadId): int
    {
        $partsResult = $this->s3Client->listParts([
            'Bucket' => $this->bucket,
            'Key' => $request->uploadId,
            'UploadId' => $s3UploadId,
        ]);

        $parts = $partsResult['Parts'];
        Assert::isList($parts);
        Assert::allIsArray($parts);

        $this->s3Client->completeMultipartUpload([
            'Bucket' => $this->bucket,
            'Key' => $request->uploadId,
            'UploadId' => $s3UploadId,
            'MultipartUpload' => [
                'Parts' => $parts,
            ],
        ]);

        $resultObject = $this->s3Client->headObject([
            'Bucket' => $this->bucket,
            'Key' => $request->uploadId,
        ]);

        Assert::true($resultObject->hasKey('ContentLength'));

        /** @var int */
        return $resultObject->get('ContentLength');
    }

    public function copyUploadToPath(string $uploadId, string $targetPath): void
    {
        $parser = new S3UriParser();
        $targetPathParts = $parser->parse($targetPath);

        $key = $targetPathParts['key'];
        Assert::string($key);

        $bucket = $targetPathParts['bucket'];
        Assert::string($bucket);

        $this->s3Client->copyObject([
            'Bucket' => $bucket,
            'Key' => urldecode($key),
            'CopySource' => sprintf('%s/%s', $this->bucket, $uploadId),
        ]);
    }

    public function deleteUpload(string $uploadId): void
    {
        $this->s3Client->deleteObject([
            'Bucket' => $this->bucket,
            'Key' => $uploadId,
        ]);
    }

    public function uploadFile(UploadRequest $request): void
    {
        $this->s3Client->putObject([
            'Bucket' => $this->bucket,
            'Key' => $request->uploadId,
            'SourceFile' => $request->uploadedFile->getRealPath(),
        ]);
    }

    public function uploadStream(StreamUpload $upload): void
    {
        $this->s3Client->putObject([
            'Bucket' => $this->bucket,
            'Key' => $upload->uploadId,
            'Body' => $upload->stream,
        ]);
    }

    public function readStream(string $uploadId, ?int $limit): StreamInterface
    {
        $params = [
            'Bucket' => $this->bucket,
            'Key' => $uploadId,
        ];

        if ($limit !== null) {
            $params['Range'] = 'bytes=0-' . $limit;
        }

        $stream = $this->s3Client->getObject($params)->get('Body');
        Assert::isInstanceOf($stream, StreamInterface::class);

        return $stream;
    }
}
