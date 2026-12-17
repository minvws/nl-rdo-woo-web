<?php

declare(strict_types=1);

namespace Shared\Domain\Ingest\Content\Extractor\Tika;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;
use Shared\Domain\Ingest\Content\ContentExtractLogContext;
use Webmozart\Assert\Assert;
use Webmozart\Assert\InvalidArgumentException;

use function is_array;
use function json_decode;

use const JSON_THROW_ON_ERROR;

readonly class TikaService
{
    public function __construct(
        private Client $client,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array<array-key, mixed>|null
     */
    public function extract(
        StreamInterface $source,
        string $contentType = 'application/pdf',
        ?ContentExtractLogContext $logContext = null,
    ): ?array {
        try {
            $content = $this->extractFromEndpoint('/tika/text', $source, $contentType);
            Assert::isArray($content, 'Tika returned a non-array response');

            return $content;
        } catch (GuzzleException | JsonException | InvalidArgumentException $exception) {
            $this->logFailure($exception, $logContext);

            return null;
        }
    }

    /**
     * @return array<array-key, string|list<string>>|null
     */
    public function extractMetadata(
        StreamInterface $source,
        string $contentType = 'application/pdf',
        ?ContentExtractLogContext $logContext = null,
    ): ?array {
        try {
            $metadata = $this->extractFromEndpoint('/meta', $source, $contentType);
            Assert::isArray($metadata, 'Tika returned a non-array metadata response');

            foreach ($metadata as $value) {
                if (is_array($value)) {
                    Assert::isList($value);
                    Assert::allString($value);
                } else {
                    Assert::string($value);
                }
            }

            return $metadata;
        } catch (GuzzleException | JsonException | InvalidArgumentException $exception) {
            $this->logFailure($exception, $logContext);

            return null;
        }
    }

    private function extractFromEndpoint(
        string $endpoint,
        StreamInterface $source,
        string $contentType,
    ): mixed {
        $result = $this->client->put(
            $endpoint,
            [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => $contentType,
                    'X-Tika-OCRmaxFileSizeToOcr' => '0',
                ],
                'body' => $source,
            ],
        );

        return json_decode($result->getBody()->getContents(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function logFailure(
        GuzzleException|JsonException|InvalidArgumentException $exception,
        ?ContentExtractLogContext $logContext,
    ): void {
        $this->logger->error('Tika failed', [
            'exception' => $exception->getMessage(),
            'context' => $logContext,
        ]);
    }
}
