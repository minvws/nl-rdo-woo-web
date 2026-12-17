<?php

declare(strict_types=1);

namespace PublicationApi\Tests\Unit\Command;

use PublicationApi\Command\PostDeployPublicationApi;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class PostDeployPublicationApiTest extends UnitTestCase
{
    public function testItHasNothingToDo(): void
    {
        $application = new Application();
        $application->addCommand(new PostDeployPublicationApi());

        $commandTester = new CommandTester($application->find('woopie:post-deploy'));
        $commandTester->execute([]);

        self::assertEquals(Command::SUCCESS, $commandTester->getStatusCode());
    }
}
