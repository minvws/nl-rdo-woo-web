<?php

declare(strict_types=1);

namespace Admin\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'woopie:post-deploy', description: 'Executes post deploy actions')]
class PostDeployAdmin extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        unset($input, $output);

        return self::SUCCESS;
    }
}
