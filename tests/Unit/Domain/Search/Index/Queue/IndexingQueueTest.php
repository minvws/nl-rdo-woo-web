<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Search\Index\Queue;

use Mockery;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Shared\Domain\Search\Index\Queue\IndexingQueue;
use Shared\Service\RabbitMq\RabbitMqManagementClient;
use Shared\Service\RabbitMq\RabbitMqQueue;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;

use function sprintf;

class IndexingQueueTest extends UnitTestCase
{
    public function testGetMessageCount(): void
    {
        $vhost = $this->getFaker()->unique()->word();
        $transportName = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();
        $waitingMessageCount = $this->getFaker()->numberBetween(1, 1000);
        $unacknowledgedMessageCount = $this->getFaker()->numberBetween(1, 1000);
        $retryMessageCount = $this->getFaker()->numberBetween(1, 1000);

        $receiver = Mockery::mock(MessageCountAwareInterface::class);
        $receiver->expects('getMessageCount')->andReturn($waitingMessageCount);

        $receiverLocator = Mockery::mock(ContainerInterface::class);
        $receiverLocator->expects('get')->with($transportName)->andReturn($receiver);

        $rabbitMqManagementClient = Mockery::mock(RabbitMqManagementClient::class);
        $rabbitMqManagementClient->expects('getQueues')
            ->with($vhost)
            ->andReturn([
                RabbitMqQueue::fromApiResponse([
                    'vhost' => $vhost,
                    'name' => $queueName,
                    'messages' => $this->getFaker()->numberBetween(1, 1000),
                    'messages_unacknowledged' => $unacknowledgedMessageCount,
                ]),
                RabbitMqQueue::fromApiResponse([
                    'vhost' => $vhost,
                    'name' => $this->getFaker()->unique()->word(),
                    'messages' => $this->getFaker()->numberBetween(1, 1000),
                ]),
                RabbitMqQueue::fromApiResponse([
                    'vhost' => $vhost,
                    'name' => sprintf('delay_%s_%s_%d_retry', $queueName, $queueName, $this->getFaker()->numberBetween(1000, 60000)),
                    'messages' => $retryMessageCount,
                ]),
            ]);

        $transport = sprintf(
            'amqp://%s:%s@%s:5672/%s/%s',
            $this->getFaker()->unique()->word(),
            $this->getFaker()->unique()->word(),
            $this->getFaker()->unique()->domainWord(),
            $vhost,
            $queueName,
        );
        $indexingQueue = new IndexingQueue(
            $rabbitMqManagementClient,
            $receiverLocator,
            Mockery::mock(LoggerInterface::class),
            [$transportName => $transport],
        );

        self::assertSame(
            $waitingMessageCount + $unacknowledgedMessageCount + $retryMessageCount,
            $indexingQueue->getMessageCount(),
        );
    }
}
