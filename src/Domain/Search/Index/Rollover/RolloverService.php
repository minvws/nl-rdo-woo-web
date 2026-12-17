<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

use Shared\Domain\Search\Index\ElasticConfig;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexDetails;
use Symfony\Component\Messenger\MessageBusInterface;

use function date;
use function in_array;

readonly class RolloverService
{
    public function __construct(
        private MessageBusInterface $messageBus,
        private ElasticConfig $elasticConfig,
    ) {
    }

    /**
     * @param array<array-key, ElasticIndexDetails> $elasticIndexDetailsList
     */
    public function getRolloverElasticIndexDetails(array $elasticIndexDetailsList): ?ElasticIndexDetails
    {
        foreach ($elasticIndexDetailsList as $elasticIndexDetails) {
            if (in_array($this->elasticConfig->readIndex, $elasticIndexDetails->aliases)) {
                continue;
            }

            if (! in_array($this->elasticConfig->writeIndex, $elasticIndexDetails->aliases)) {
                continue;
            }

            return $elasticIndexDetails;
        }

        return null;
    }

    public function makeLive(string $indexName): void
    {
        $this->messageBus->dispatch(
            new SetElasticAliasCommand(
                indexName: $indexName,
                aliasName: $this->elasticConfig->readIndex,
            ),
        );

        $this->messageBus->dispatch(
            new SetElasticAliasCommand(
                indexName: $indexName,
                aliasName: $this->elasticConfig->writeIndex,
            ),
        );
    }

    public function initiateRollover(): void
    {
        $this->messageBus->dispatch(
            new InitiateElasticRolloverCommand(
                indexName: $this->elasticConfig->indexPrefix . date('Ymd-His'),
            ),
        );
    }
}
