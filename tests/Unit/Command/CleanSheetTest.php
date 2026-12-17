<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Command;

use ArrayIterator;
use Doctrine\ORM\EntityManagerInterface;
use Mockery;
use Shared\Command\CleanSheet;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexManager;
use Shared\Domain\WooIndex\WooIndexSitemapService;
use Shared\Service\RabbitMq\RabbitMqManagementClient;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\HelperSet;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Tester\CommandTester;

use function sprintf;

class CleanSheetTest extends UnitTestCase
{
    public function testExecuteHappyFlow(): void
    {
        $vhost = $this->getFaker()->unique()->word();
        $queueName = $this->getFaker()->unique()->word();

        $entityManager = Mockery::mock(EntityManagerInterface::class);
        $entityManager->expects('createQueryBuilder->delete->getQuery->execute')->times(7);

        $indexService = Mockery::mock(ElasticIndexManager::class);
        $indexService->expects('delete')
            ->with('woopie');
        $indexService->expects('createLatestWithAliases')
            ->with('woopie');

        $rabbitMqManagementClient = Mockery::mock(RabbitMqManagementClient::class);
        $rabbitMqManagementClient->expects('purgeQueue')->with($vhost, $queueName);

        $wooIndexSitemapService = Mockery::mock(WooIndexSitemapService::class);
        $wooIndexSitemapService->expects('cleanupAllSitemaps');

        $helperSet = Mockery::mock(HelperSet::class);
        $helperSet->expects('getIterator')
            ->andReturn(new ArrayIterator());

        $cacheClearCommand = Mockery::mock(Command::class);
        $cacheClearCommand->expects('setApplication');
        $cacheClearCommand->expects('isEnabled')
            ->andReturnTrue();
        $cacheClearCommand->expects('getDefinition')
            ->andReturn(new InputDefinition());
        $cacheClearCommand->expects('getName')
            ->times(2)
            ->andReturn('cache:pool:clear');
        $cacheClearCommand->expects('getAliases')
            ->times(3)
            ->andReturn([]);
        $cacheClearCommand->expects('getHelperSet')
            ->andReturn($helperSet);
        $cacheClearCommand->expects('getSubscribedSignals')
            ->andReturn([]);
        $cacheClearCommand->expects('run');

        $application = new Application();
        $application->addCommand(
            new CleanSheet(
                [sprintf(
                    'amqp://%s:%s@%s:5672/%s/%s',
                    $this->getFaker()->unique()->word(),
                    $this->getFaker()->unique()->word(),
                    $this->getFaker()->unique()->domainWord(),
                    $vhost,
                    $queueName,
                )],
                $entityManager,
                $indexService,
                $rabbitMqManagementClient,
                $wooIndexSitemapService,
            ),
        );
        $application->addCommand($cacheClearCommand);

        $commandTester = new CommandTester($application->find('woopie:dev:clean-sheet'));
        $commandTester->execute(['--force' => 1, '--index' => 'woopie']);

        self::assertEquals(0, $commandTester->getStatusCode());
    }
}
