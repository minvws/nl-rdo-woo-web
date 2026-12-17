<?php

declare(strict_types=1);

namespace Admin\Tests\Unit\Command;

use Admin\Command\PostDeployAdmin;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class PostDeployAdminTest extends UnitTestCase
{
    public function testItHasNothingToDo(): void
    {
        $application = new Application();
        $application->addCommand(new PostDeployAdmin());

        $commandTester = new CommandTester($application->find('woopie:post-deploy'));
        $commandTester->execute([]);

        self::assertEquals(Command::SUCCESS, $commandTester->getStatusCode());
    }
}
