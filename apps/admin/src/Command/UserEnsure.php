<?php

declare(strict_types=1);

namespace Admin\Command;

use Admin\Domain\Authentication\UserService;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webmozart\Assert\Assert;

use function array_unique;
use function array_values;
use function is_string;
use function mb_strtolower;
use function preg_match;
use function sprintf;

#[AsCommand(
    name: self::COMMAND_NAME,
    description: 'Creates a user with a known password, or sets that password when the user exists',
    help: 'Creates a user with a known password, or sets that password and adds the given roles when the user exists. '
        . 'For local environments.',
)]
class UserEnsure extends Command
{
    public const string COMMAND_NAME = 'woopie:user:ensure';

    public function __construct(
        private readonly UserService $userService,
        private readonly UserRepository $userRepository,
        private readonly OrganisationRepository $organisationRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDefinition([
                new InputArgument('email', InputArgument::REQUIRED, 'Email of the user'),
                new InputArgument('name', InputArgument::REQUIRED, 'Full name of the user, when it is created'),
                new InputOption('password', null, InputOption::VALUE_REQUIRED, 'The password'),
                new InputOption('totp-secret', null, InputOption::VALUE_REQUIRED, 'A base32 TOTP secret, kept otherwise'),
                new InputOption('tenant-admin', 't', InputOption::VALUE_NONE, 'Gives the user the tenant admin role'),
                new InputOption('platform-admin', null, InputOption::VALUE_NONE, 'Gives the user the platform admin role'),
            ]);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = $input->getArgument('email');
        Assert::string($email);
        $name = $input->getArgument('name');
        Assert::string($name);

        $password = $input->getOption('password');
        if (! is_string($password) || $password === '') {
            $output->writeln('<error>--password is required.</error>');

            return self::FAILURE;
        }

        $totpSecret = $input->getOption('totp-secret');
        Assert::nullOrString($totpSecret);
        if ($totpSecret !== null && preg_match('/^[A-Z2-7]{16,}$/', $totpSecret) !== 1) {
            $output->writeln('<error>--totp-secret must be at least 16 base32 characters (A-Z, 2-7).</error>');

            return self::FAILURE;
        }

        $user = $this->userRepository->findOneBy(['email' => mb_strtolower($email)]);
        $created = ! $user instanceof User;
        if (! $user instanceof User) {
            $organisation = $this->organisationRepository->oldest();
            if (! $organisation instanceof Organisation) {
                $output->writeln('<error>This tenant does not have any organisation yet.</error>');

                return self::FAILURE;
            }

            $roles = $this->getRoles($input);
            if ($roles === []) {
                $roles = [Role::VIEW_ACCESS->value];
            }
            ['user' => $user] = $this->userService->createUser($name, $email, $roles, $organisation);
        } else {
            $user->setRoles(array_values(array_unique([...$user->getRoles(), ...$this->getRoles($input)])));
        }

        $this->userService->setCredentials($user, $password, $totpSecret);

        $output->writeln(sprintf('User <info>%s</info> %s, with the given password.', $user->getEmail(), $created ? 'created' : 'updated'));
        if ($totpSecret === null) {
            $output->writeln(sprintf('Get its 2fa code with: bin/console %s %s', UserTotpCode::COMMAND_NAME, $user->getEmail()));
        }

        return self::SUCCESS;
    }

    /**
     * @return list<value-of<Role>>
     */
    private function getRoles(InputInterface $input): array
    {
        $roles = [];
        if ($input->getOption('tenant-admin')) {
            $roles[] = Role::TENANT_ADMIN->value;
        }
        if ($input->getOption('platform-admin')) {
            $roles[] = Role::PLATFORM_ADMIN->value;
        }

        return $roles;
    }
}
