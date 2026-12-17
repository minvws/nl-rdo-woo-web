<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\RabbitMq;

use Mockery;
use Shared\Service\RabbitMq\RabbitMqManagementClient;
use Shared\Service\RabbitMq\RabbitMqManagementException;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

use function sprintf;

class RabbitMqManagementClientTest extends UnitTestCase
{
    public function testGetQueues(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();

        $response = Mockery::mock(ResponseInterface::class);
        $response->expects('toArray')->andReturn([]);

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('GET', '/api/queues')
            ->andReturn($response);

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        self::assertSame([], $rabbitMqManagementClient->getQueues());
    }

    public function testGetQueuesWhenRequestFails(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();
        $vhost = $this->getFaker()->unique()->word();

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('GET', sprintf('/api/queues/%s', $vhost))
            ->andThrow(new TransportException($this->getFaker()->sentence()));

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        self::expectException(RabbitMqManagementException::class);

        $rabbitMqManagementClient->getQueues($vhost);
    }

    public function testIsAlive(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();

        $response = Mockery::mock(ResponseInterface::class);
        $response->expects('toArray')->andReturn([]);

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('GET', '/api/overview')
            ->andReturn($response);

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        self::assertTrue($rabbitMqManagementClient->isAlive());
    }

    public function testIsAliveWhenReqeustFails(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('GET', '/api/overview')
            ->andThrow(new TransportException($this->getFaker()->sentence()));

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        self::assertFalse($rabbitMqManagementClient->isAlive());
    }

    public function testPurgeQueue(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();
        $vhost = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();

        $response = Mockery::mock(ResponseInterface::class);
        $response->expects('getStatusCode')->andReturn(Response::HTTP_NO_CONTENT);

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('DELETE', sprintf('/api/queues/%s/%s/contents', $vhost, $queueName))
            ->andReturn($response);

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        $rabbitMqManagementClient->purgeQueue($vhost, $queueName);
    }

    public function testPurgeQueueWhenNotFound(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();
        $vhost = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();

        $response = Mockery::mock(ResponseInterface::class);
        $response->expects('getStatusCode')->andReturn(Response::HTTP_NOT_FOUND);

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('DELETE', sprintf('/api/queues/%s/%s/contents', $vhost, $queueName))
            ->andReturn($response);

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        self::expectException(RabbitMqManagementException::class);

        $rabbitMqManagementClient->purgeQueue($vhost, $queueName);
    }

    public function testPurgeQueueWithTransportException(): void
    {
        $rabbitMqStatsUrl = $this->getFaker()->url();
        $vhost = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();

        $scopedHttpClient = Mockery::mock(HttpClientInterface::class);
        $scopedHttpClient->expects('request')
            ->with('DELETE', sprintf('/api/queues/%s/%s/contents', $vhost, $queueName))
            ->andThrow(new TransportException($this->getFaker()->sentence()));

        $httpClient = Mockery::mock(HttpClientInterface::class);
        $httpClient->expects('withOptions')
            ->with(['base_uri' => $rabbitMqStatsUrl, 'timeout' => 2.0])
            ->andReturn($scopedHttpClient);

        $rabbitMqManagementClient = new RabbitMqManagementClient($httpClient, $rabbitMqStatsUrl);

        self::expectException(RabbitMqManagementException::class);

        $rabbitMqManagementClient->purgeQueue($vhost, $queueName);
    }
}
