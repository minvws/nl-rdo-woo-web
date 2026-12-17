<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\RabbitMq;

use Shared\Service\RabbitMq\RabbitMqQueue;
use Shared\Tests\Unit\UnitTestCase;

use function sprintf;

class RabbitMqQueueTest extends UnitTestCase
{
    public function testFromApiResponse(): void
    {
        $vhost = $this->getFaker()->unique()->word();
        $name = $this->getFaker()->unique()->word();

        $queue = RabbitMqQueue::fromApiResponse([
            'vhost' => $vhost,
            'name' => $name,
        ]);

        self::assertSame($vhost, $queue->vhost);
        self::assertSame($name, $queue->name);
        self::assertNull($queue->node);
        self::assertNull($queue->messages);
        self::assertNull($queue->messagesReady);
        self::assertNull($queue->messagesUnacknowledged);
        self::assertNull($queue->published);
        self::assertNull($queue->publishRate);
        self::assertNull($queue->delivered);
        self::assertNull($queue->deliverRate);
    }

    public function testfromApiResponseWithRetryQueue(): void
    {
        $vhost = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();
        $otherQueueName = $this->getFaker()->unique()->word();
        $delay = $this->getFaker()->numberBetween(1000, 60000);

        $queue = RabbitMqQueue::fromApiResponse([
            'vhost' => $vhost,
            'name' => sprintf('delay_%s_%s_%d_retry', $queueName, $queueName, $delay),
        ]);

        self::assertTrue($queue->isRetryQueueFor($queueName));
        self::assertFalse($queue->isRetryQueueFor($otherQueueName));
    }
}
