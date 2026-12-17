<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Queue;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Shared\Service\RabbitMq\AmqpDsn;
use Shared\Service\RabbitMq\RabbitMqManagementClient;
use Shared\Service\RabbitMq\RabbitMqManagementException;
use Shared\Service\RabbitMq\RabbitMqQueue;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Exception\TransportException;
use Symfony\Component\Messenger\Transport\Receiver\MessageCountAwareInterface;
use Webmozart\Assert\Assert;

readonly class IndexingQueue
{
    /**
     * @param array<string, string> $transportDsns
     */
    public function __construct(
        private RabbitMqManagementClient $rabbitMqManagementClient,
        #[Autowire(service: 'messenger.receiver_locator')]
        private ContainerInterface $receiverLocator,
        private LoggerInterface $logger,
        #[SensitiveParameter]
        #[Autowire([
            'high' => '%high_transport_dsn%',
            'ingestor' => '%ingestor_transport_dsn%',
            'esupdater' => '%esupdater_transport_dsn%',
        ])]
        private array $transportDsns,
    ) {
    }

    public function getMessageCount(): ?int
    {
        $messageCount = 0;

        foreach ($this->transportDsns as $transportName => $transportDsn) {
            $amqpDsn = AmqpDsn::fromString($transportDsn);

            try {
                $waitingMessageCount = $this->getWaitingMessageCount($transportName);
                $rabbitMqQueues = $this->rabbitMqManagementClient->getQueues($amqpDsn->vhost);
            } catch (TransportException | RabbitMqManagementException $exception) {
                $this->logger->warning('Could not read the indexing queues from RabbitMQ', [
                    'exception' => $exception->getMessage(),
                ]);

                return null;
            }

            $messageCount += $waitingMessageCount + $this->countMessages($rabbitMqQueues, $amqpDsn);
        }

        return $messageCount;
    }

    private function getWaitingMessageCount(string $transportName): int
    {
        $receiver = $this->receiverLocator->get($transportName);
        Assert::isInstanceOf($receiver, MessageCountAwareInterface::class);

        return $receiver->getMessageCount();
    }

    /**
     * @param list<RabbitMqQueue> $rabbitMqQueues
     */
    private function countMessages(array $rabbitMqQueues, AmqpDsn $amqpDsn): int
    {
        $messageCount = 0;

        foreach ($rabbitMqQueues as $rabbitMqQueue) {
            $messageCount += $this->countQueueMessages($rabbitMqQueue, $amqpDsn);
        }

        return $messageCount;
    }

    private function countQueueMessages(RabbitMqQueue $rabbitMqQueue, AmqpDsn $amqpDsn): int
    {
        if ($rabbitMqQueue->name === $amqpDsn->queueName && $rabbitMqQueue->messagesUnacknowledged !== null) {
            return $rabbitMqQueue->messagesUnacknowledged;
        }

        if ($rabbitMqQueue->isRetryQueueFor($amqpDsn->queueName) && $rabbitMqQueue->messages !== null) {
            return $rabbitMqQueue->messages;
        }

        return 0;
    }
}
