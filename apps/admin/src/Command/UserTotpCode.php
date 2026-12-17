<?php

declare(strict_types=1);

namespace Admin\Command;

use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpFactory;
use Shared\Service\Security\User;
use Shared\Service\Security\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Webmozart\Assert\Assert;

#[AsCommand(
    name: self::COMMAND_NAME,
    description: 'Shows the current 2fa code of a user',
    help: 'Shows the current 2fa code of a user, so a local environment can log in without an authenticator app',
)]
class UserTotpCode extends Command
{
    public const string COMMAND_NAME = 'woopie:user:totp-code';

    public function __construct(
        private readonly UserRepository $userRepository,
        #[Autowire(service: 'scheb_two_factor.security.totp_factory')]
        private readonly TotpFactory $totpFactory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDefinition([
                new InputArgument('email', InputArgument::REQUIRED, 'Email of the user'),
                new InputOption('bare', null, InputOption::VALUE_NONE, 'Only print the code, and errors to stderr'),
            ]);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = $input->getArgument('email');
        Assert::string($email);

        $bare = $input->getOption('bare') === true;
        $messages = $bare && $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;

        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (! $user instanceof User) {
            $messages->writeln("User <info>{$email}</info> not found.");

            return self::FAILURE;
        }

        if ($user->getMfaToken() === null || $user->getMfaToken() === '') {
            $messages->writeln("User <info>{$email}</info> has no 2fa token.");

            return self::FAILURE;
        }

        $totp = $this->totpFactory->createTotpForUser($user);
        if ($bare) {
            $output->writeln($totp->now(), OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        }

        $output->writeln("Code: <info>{$totp->now()}</info> (valid for another {$totp->expiresIn()} seconds)");

        return self::SUCCESS;
    }
}
