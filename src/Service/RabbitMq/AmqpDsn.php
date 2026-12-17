<?php

declare(strict_types=1);

namespace Shared\Service\RabbitMq;

use SensitiveParameter;
use Webmozart\Assert\Assert;

use function explode;
use function ltrim;
use function parse_url;
use function urldecode;

use const PHP_URL_PATH;

readonly class AmqpDsn
{
    public function __construct(
        public string $vhost,
        public string $queueName,
    ) {
    }

    public static function fromString(#[SensitiveParameter] string $dsn): self
    {
        $path = parse_url($dsn, PHP_URL_PATH);
        Assert::string($path);

        $pathParts = explode('/', ltrim($path, '/'));
        Assert::count($pathParts, 2);

        return new self(urldecode($pathParts[0]), $pathParts[1]);
    }
}
