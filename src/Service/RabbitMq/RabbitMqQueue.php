<?php

declare(strict_types=1);

namespace Shared\Service\RabbitMq;

use Webmozart\Assert\Assert;

use function array_key_exists;
use function sprintf;
use function str_starts_with;

readonly class RabbitMqQueue
{
    public function __construct(
        public string $vhost,
        public string $name,
        public ?string $node,
        public ?int $messages,
        public ?int $messagesReady,
        public ?int $messagesUnacknowledged,
        public ?int $published,
        public ?float $publishRate,
        public ?int $delivered,
        public ?float $deliverRate,
    ) {
    }

    /**
     * @param array<array-key, mixed> $queueData
     */
    public static function fromApiResponse(array $queueData): self
    {
        Assert::string($queueData['vhost']);
        Assert::string($queueData['name']);

        $messageStats = self::getOptionalArray($queueData, 'message_stats');

        return new self(
            $queueData['vhost'],
            $queueData['name'],
            self::getOptionalString($queueData, 'node'),
            self::getOptionalInt($queueData, 'messages'),
            self::getOptionalInt($queueData, 'messages_ready'),
            self::getOptionalInt($queueData, 'messages_unacknowledged'),
            self::getOptionalInt($messageStats, 'publish'),
            self::getOptionalRate($messageStats, 'publish_details'),
            self::getOptionalInt($messageStats, 'deliver_get'),
            self::getOptionalRate($messageStats, 'deliver_get_details'),
        );
    }

    public function isRetryQueueFor(string $queueName): bool
    {
        return str_starts_with($this->name, sprintf('delay_%s_', $queueName));
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private static function getOptionalArray(array $data, string $key): array
    {
        if (! array_key_exists($key, $data)) {
            return [];
        }

        Assert::isArray($data[$key]);

        return $data[$key];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function getOptionalString(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data)) {
            return null;
        }

        Assert::string($data[$key]);

        return $data[$key];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function getOptionalInt(array $data, string $key): ?int
    {
        if (! array_key_exists($key, $data)) {
            return null;
        }

        Assert::integer($data[$key]);

        return $data[$key];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function getOptionalRate(array $data, string $key): ?float
    {
        $details = self::getOptionalArray($data, $key);
        if (! array_key_exists('rate', $details)) {
            return null;
        }

        Assert::numeric($details['rate']);

        return (float) $details['rate'];
    }
}
