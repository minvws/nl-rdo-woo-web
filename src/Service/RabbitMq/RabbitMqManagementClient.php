<?php

declare(strict_types=1);

namespace Shared\Service\RabbitMq;

use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Webmozart\Assert\Assert;

use function rawurlencode;
use function sprintf;

readonly class RabbitMqManagementClient
{
    private HttpClientInterface $httpClient;

    /**
     * @throws TransportExceptionInterface
     */
    public function __construct(
        HttpClientInterface $httpClient,
        #[SensitiveParameter]
        #[Autowire(param: 'rabbitmq_stats_url')]
        string $rabbitMqStatsUrl,
    ) {
        $this->httpClient = $httpClient->withOptions([
            'base_uri' => $rabbitMqStatsUrl,
            'timeout' => 2.0,
        ]);
    }

    /**
     * @return list<RabbitMqQueue>
     */
    public function getQueues(?string $vhost = null): array
    {
        $rabbitMqQueues = [];
        foreach ($this->getJson($this->getQueuesPath($vhost)) as $queueData) {
            Assert::isArray($queueData);

            $rabbitMqQueues[] = RabbitMqQueue::fromApiResponse($queueData);
        }

        return $rabbitMqQueues;
    }

    public function isAlive(): bool
    {
        try {
            $this->getJson('/api/overview');
        } catch (RabbitMqManagementException) {
            return false;
        }

        return true;
    }

    public function purgeQueue(string $vhost, string $queueName): void
    {
        $path = sprintf('/api/queues/%s/%s/contents', rawurlencode($vhost), rawurlencode($queueName));

        try {
            $statusCode = $this->httpClient->request('DELETE', $path)->getStatusCode();
        } catch (ExceptionInterface $exception) {
            throw RabbitMqManagementException::forFailedRequest($path, $exception);
        }

        if ($statusCode !== Response::HTTP_NO_CONTENT) {
            throw RabbitMqManagementException::forUnexpectedStatusCode($path, $statusCode);
        }
    }

    private function getQueuesPath(?string $vhost): string
    {
        if ($vhost === null) {
            return '/api/queues';
        }

        return sprintf('/api/queues/%s', rawurlencode($vhost));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function getJson(string $path): array
    {
        try {
            return $this->httpClient->request('GET', $path)->toArray();
        } catch (ExceptionInterface $exception) {
            throw RabbitMqManagementException::forFailedRequest($path, $exception);
        }
    }
}
