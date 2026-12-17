<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\RabbitMq;

use Shared\Service\RabbitMq\AmqpDsn;
use Shared\Tests\Unit\UnitTestCase;
use Webmozart\Assert\InvalidArgumentException;

use function sprintf;

class AmqpDsnTest extends UnitTestCase
{
    public function testFromString(): void
    {
        $user = $this->getFaker()->unique()->word();
        $password = $this->getFaker()->unique()->word();
        $host = $this->getFaker()->unique()->domainWord();
        $vhost = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();

        $amqpDsn = AmqpDsn::fromString(sprintf('amqp://%s:%s@%s:5672/%s/%s', $user, $password, $host, $vhost, $queueName));

        self::assertSame($vhost, $amqpDsn->vhost);
        self::assertSame($queueName, $amqpDsn->queueName);
    }

    public function testFromStringDecodesTheDefaultVhost(): void
    {
        $user = $this->getFaker()->unique()->word();
        $password = $this->getFaker()->unique()->word();
        $host = $this->getFaker()->unique()->domainWord();
        $queueName = $this->getFaker()->unique()->word();

        $amqpDsn = AmqpDsn::fromString(sprintf('amqp://%s:%s@%s:5672/%%2f/%s', $user, $password, $host, $queueName));

        self::assertSame('/', $amqpDsn->vhost);
        self::assertSame($queueName, $amqpDsn->queueName);
    }

    public function testFromStringWithoutQueueName(): void
    {
        $user = $this->getFaker()->unique()->word();
        $password = $this->getFaker()->unique()->word();
        $host = $this->getFaker()->unique()->domainWord();
        $vhost = $this->getFaker()->unique()->word();

        self::expectException(InvalidArgumentException::class);

        AmqpDsn::fromString(sprintf('amqp://%s:%s@%s:5672/%s', $user, $password, $host, $vhost));
    }
}
