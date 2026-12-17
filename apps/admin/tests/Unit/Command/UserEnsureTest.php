<?php

declare(strict_types=1);

namespace Admin\Tests\Unit\Command;

use Admin\Command\UserEnsure;
use Admin\Domain\Authentication\UserService;
use Mockery;
use Mockery\MockInterface;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\UserRepository;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class UserEnsureTest extends UnitTestCase
{
    private const string SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    private UserService&MockInterface $userService;
    private UserRepository&MockInterface $userRepository;
    private OrganisationRepository&MockInterface $organisationRepository;
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $this->userService = Mockery::mock(UserService::class);
        $this->userRepository = Mockery::mock(UserRepository::class);
        $this->organisationRepository = Mockery::mock(OrganisationRepository::class);

        $this->commandTester = new CommandTester(
            new UserEnsure($this->userService, $this->userRepository, $this->organisationRepository),
        );
    }

    public function testExecuteCreatesAMissingUser(): void
    {
        $organisation = Mockery::mock(Organisation::class);
        $user = new User();
        $user->setEmail('minvws@woo.local');

        $this->userRepository->expects('findOneBy')->with(['email' => 'minvws@woo.local'])->andReturnNull();
        $this->organisationRepository->expects('oldest')->andReturn($organisation);
        $this->userService->expects('createUser')
            ->with('Minvws Admin', 'MinVWS@woo.local', [Role::TENANT_ADMIN->value], $organisation)
            ->andReturn(['plainPassword' => 'generated', 'user' => $user]);
        $this->userService->expects('setCredentials')->with($user, 'password', null);

        $this->commandTester->execute([
            'email' => 'MinVWS@woo.local',
            'name' => 'Minvws Admin',
            '--password' => 'password',
            '--tenant-admin' => true,
        ]);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
        self::assertStringContainsString('User minvws@woo.local created, with the given password.', $this->commandTester->getDisplay());
        self::assertStringContainsString('woopie:user:totp-code minvws@woo.local', $this->commandTester->getDisplay());
    }

    public function testExecuteCreatesAMissingTenantAndPlatformAdmin(): void
    {
        $organisation = Mockery::mock(Organisation::class);
        $user = new User();
        $user->setEmail('robot@woo.local');

        $this->userRepository->expects('findOneBy')->with(['email' => 'robot@woo.local'])->andReturnNull();
        $this->organisationRepository->expects('oldest')->andReturn($organisation);
        $this->userService->expects('createUser')
            ->with('Robot Admin', 'robot@woo.local', [Role::TENANT_ADMIN->value, Role::PLATFORM_ADMIN->value], $organisation)
            ->andReturn(['plainPassword' => 'generated', 'user' => $user]);
        $this->userService->expects('setCredentials')->with($user, 'password', null);

        $this->commandTester->execute([
            'email' => 'robot@woo.local',
            'name' => 'Robot Admin',
            '--password' => 'password',
            '--tenant-admin' => true,
            '--platform-admin' => true,
        ]);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
    }

    public function testExecuteUpdatesAnExistingUserWithATotpSecret(): void
    {
        $user = new User();
        $user->setEmail('minvws@woo.local');

        $this->userRepository->expects('findOneBy')->with(['email' => 'minvws@woo.local'])->andReturn($user);
        $this->organisationRepository->expects('oldest')->never();
        $this->userService->expects('createUser')->never();
        $this->userService->expects('setCredentials')->with($user, 'password', self::SECRET);

        $this->commandTester->execute([
            'email' => 'minvws@woo.local',
            'name' => 'Minvws Admin',
            '--password' => 'password',
            '--totp-secret' => self::SECRET,
        ]);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
        self::assertStringContainsString('User minvws@woo.local updated, with the given password.', $this->commandTester->getDisplay());
        self::assertStringNotContainsString('totp-code', $this->commandTester->getDisplay());
    }

    public function testExecuteAddsTheGivenRolesToAnExistingUser(): void
    {
        $user = new User();
        $user->setEmail('robot@woo.local');
        $user->setRoles([Role::TENANT_ADMIN->value]);

        $this->userRepository->expects('findOneBy')->with(['email' => 'robot@woo.local'])->andReturn($user);
        $this->userService->expects('createUser')->never();
        $this->userService->expects('setCredentials')->with($user, 'password', null);

        $this->commandTester->execute([
            'email' => 'robot@woo.local',
            'name' => 'Robot Admin',
            '--password' => 'password',
            '--tenant-admin' => true,
            '--platform-admin' => true,
        ]);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
        self::assertSame([Role::TENANT_ADMIN->value, Role::PLATFORM_ADMIN->value], $user->getRoles());
    }

    public function testExecuteFailsWithoutPassword(): void
    {
        $this->userService->expects('setCredentials')->never();

        $this->commandTester->execute(['email' => 'minvws@woo.local', 'name' => 'Minvws Admin']);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString('--password is required.', $this->commandTester->getDisplay());
    }

    public function testExecuteFailsWithAnInvalidTotpSecret(): void
    {
        $this->userService->expects('setCredentials')->never();

        $this->commandTester->execute([
            'email' => 'minvws@woo.local',
            'name' => 'Minvws Admin',
            '--password' => 'password',
            '--totp-secret' => 'not-base32',
        ]);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString('--totp-secret must be at least 16 base32 characters', $this->commandTester->getDisplay());
    }

    public function testExecuteFailsWithoutOrganisation(): void
    {
        $this->userRepository->expects('findOneBy')->andReturnNull();
        $this->organisationRepository->expects('oldest')->andReturnNull();
        $this->userService->expects('createUser')->never();

        $this->commandTester->execute([
            'email' => 'minvws@woo.local',
            'name' => 'Minvws Admin',
            '--password' => 'password',
        ]);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString('does not have any organisation yet', $this->commandTester->getDisplay());
    }
}
