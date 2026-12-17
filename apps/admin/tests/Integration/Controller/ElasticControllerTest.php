<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller;

use Admin\Tests\Integration\AdminWebTestCase;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Mockery;
use Shared\DataCollector\CollectorClient;
use Shared\Domain\Search\Index\ElasticConfig;
use Shared\Domain\Search\Index\ElasticDocumentType;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexDetails;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexManager;
use Shared\Domain\Search\Index\Queue\IndexingQueue;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\UserFactory;

final class ElasticControllerTest extends AdminWebTestCase
{
    public function testIndexShowsRolloverStatistics(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->asPlatformAdmin()
            ->isEnabled()
            ->create();

        WooDecisionFactory::createOne();

        $elasticIndexDetails = new ElasticIndexDetails(
            $this->getFaker()->slug(),
            $this->getFaker()->word(),
            $this->getFaker()->word(),
            $this->getFaker()->numerify(),
            $this->getFaker()->numerify(),
            $this->getFaker()->numerify(),
            [self::fromContainer(ElasticConfig::class)->writeIndex],
        );

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('list')->andReturn([$elasticIndexDetails]);
        self::getContainer()->set(ElasticIndexManager::class, $elasticIndexManager);

        $elasticsearch = Mockery::mock(Elasticsearch::class);
        $elasticsearch->expects('asArray')->andReturn([
            'aggregations' => [
                'toplevel_type' => [
                    'buckets' => [
                        [
                            'key' => ElasticDocumentType::WOO_DECISION->value,
                            'doc_count' => $this->getFaker()->randomNumber(),
                            'main_types_only' => [
                                'doc_count' => $this->getFaker()->randomNumber(),
                            ],
                            'sublevel_type' => [
                                'buckets' => [
                                    [
                                        'key' => ElasticDocumentType::WOO_DECISION_MAIN_DOCUMENT->value,
                                        'doc_count' => $this->getFaker()->randomNumber(),
                                        'pages' => [
                                            'doc_count' => $this->getFaker()->randomNumber(),
                                        ],
                                    ],
                                    [
                                        'key' => ElasticDocumentType::WOO_DECISION_DOCUMENT->value,
                                        'doc_count' => $this->getFaker()->randomNumber(),
                                        'pages' => [
                                            'doc_count' => $this->getFaker()->randomNumber(),
                                        ],
                                    ],
                                    [
                                        'key' => ElasticDocumentType::ATTACHMENT->value,
                                        'doc_count' => $this->getFaker()->randomNumber(),
                                        'pages' => [
                                            'doc_count' => $this->getFaker()->randomNumber(),
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'key' => ElasticDocumentType::SUBJECT->value,
                            'doc_count' => $this->getFaker()->randomNumber(),
                        ],
                    ],
                ],
            ],
        ]);

        $collectorClient = Mockery::mock(CollectorClient::class);
        $collectorClient->expects('search')->andReturn($elasticsearch);
        self::getContainer()->set(CollectorClient::class, $collectorClient);

        $indexingQueue = Mockery::mock(IndexingQueue::class);
        $indexingQueue->expects('getMessageCount')->andReturn($this->getFaker()->randomNumber());
        self::getContainer()->set(IndexingQueue::class, $indexingQueue);

        $client->loginUser($user, 'balie')->request('GET', '/balie/elastic');

        self::assertResponseIsSuccessful();
    }
}
