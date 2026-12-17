<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Command\Index;

use Mockery;
use Mockery\MockInterface;
use Shared\Command\Index\Create;
use Shared\Domain\Search\Index\ElasticConfig;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexManager;
use Shared\Tests\ElasticConfigFactory;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class CreateTest extends UnitTestCase
{
    public function testExecute(): void
    {
        $name = $this->getFaker()->word();

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('exists')
            ->andReturn(false);
        $elasticIndexManager->expects('create')
            ->with($name)
            ->andReturn(true);
        $application = new Application();
        $application->addCommand(new Create($elasticIndexManager, ElasticConfigFactory::default()));

        $command = $application->find(Create::COMMAND_NAME);
        $commandTester = new CommandTester($command);

        $commandTester->execute([
            'name' => $name,
        ]);

        self::assertEquals(Create::SUCCESS, $commandTester->getStatusCode());
    }

    public function testExecuteWithAliases(): void
    {
        $name = $this->getFaker()->word();

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('exists')
            ->andReturn(false);
        $elasticIndexManager->expects('create')
            ->with($name)
            ->andReturn(true);
        $config = ElasticConfigFactory::default();
        $elasticIndexManager->expects('switch')->with($config->readIndex, '*', $name);
        $elasticIndexManager->expects('switch')->with($config->writeIndex, '*', $name);

        $application = new Application();
        $application->addCommand(new Create($elasticIndexManager, $config));

        $command = $application->find(Create::COMMAND_NAME);
        $commandTester = new CommandTester($command);

        $commandTester->execute([
            'name' => $name,
            '--read' => true,
            '--write' => true,
        ]);

        self::assertEquals(Create::SUCCESS, $commandTester->getStatusCode());
    }

    public function testExecuteFailsWhenIndexExists(): void
    {
        $name = $this->getFaker()->word();

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('exists')->with($name)->andReturn(true);
        $elasticIndexManager->expects('create')->never();

        $commandTester = $this->createCommandTester($elasticIndexManager, ElasticConfigFactory::default());
        $commandTester->execute(['name' => $name]);

        self::assertEquals(Create::FAILURE, $commandTester->getStatusCode());
    }

    public function testExecuteWithIfNotExistsSucceedsWhenIndexExists(): void
    {
        $name = $this->getFaker()->word();

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('exists')->with($name)->andReturn(true);
        $elasticIndexManager->expects('create')->never();
        $elasticIndexManager->expects('switch')->never();

        $commandTester = $this->createCommandTester($elasticIndexManager, ElasticConfigFactory::default());
        $commandTester->execute([
            'name' => $name,
            '--read' => true,
            '--write' => true,
            '--if-not-exists' => true,
        ]);

        self::assertEquals(Create::SUCCESS, $commandTester->getStatusCode());
        self::assertStringContainsString("Index {$name} already exist.", $commandTester->getDisplay());
    }

    public function testExecuteWithIfNotExistsSucceedsWhenAliasExists(): void
    {
        $name = $this->getFaker()->word();
        $config = ElasticConfigFactory::default();

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('exists')->with($name)->andReturn(false);
        $elasticIndexManager->expects('exists')->with($config->readIndex)->andReturn(true);
        $elasticIndexManager->expects('create')->never();
        $elasticIndexManager->expects('switch')->never();

        $commandTester = $this->createCommandTester($elasticIndexManager, $config);
        $commandTester->execute([
            'name' => $name,
            '--read' => true,
            '--write' => true,
            '--if-not-exists' => true,
        ]);

        self::assertEquals(Create::SUCCESS, $commandTester->getStatusCode());
        self::assertStringContainsString("Alias {$config->readIndex} already exists", $commandTester->getDisplay());
    }

    public function testExecuteWithIfNotExistsCreatesIndexWithAliases(): void
    {
        $name = $this->getFaker()->word();
        $config = ElasticConfigFactory::default();

        $elasticIndexManager = Mockery::mock(ElasticIndexManager::class);
        $elasticIndexManager->expects('exists')->with($name)->andReturn(false);
        $elasticIndexManager->expects('exists')->with($config->readIndex)->andReturn(false);
        $elasticIndexManager->expects('exists')->with($config->writeIndex)->andReturn(false);
        $elasticIndexManager->expects('create')->with($name);
        $elasticIndexManager->expects('switch')->with($config->readIndex, '*', $name);
        $elasticIndexManager->expects('switch')->with($config->writeIndex, '*', $name);

        $commandTester = $this->createCommandTester($elasticIndexManager, $config);
        $commandTester->execute([
            'name' => $name,
            '--read' => true,
            '--write' => true,
            '--if-not-exists' => true,
        ]);

        self::assertEquals(Create::SUCCESS, $commandTester->getStatusCode());
    }

    private function createCommandTester(ElasticIndexManager&MockInterface $elasticIndexManager, ElasticConfig $config): CommandTester
    {
        $application = new Application();
        $application->addCommand(new Create($elasticIndexManager, $config));

        return new CommandTester($application->find(Create::COMMAND_NAME));
    }
}
