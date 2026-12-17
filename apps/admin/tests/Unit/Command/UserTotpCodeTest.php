<?php

declare(strict_types=1);

namespace Admin\Tests\Unit\Command;

use Admin\Command\UserTotpCode;
use Mockery;
use Mockery\MockInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpFactory;
use Shared\Service\Security\User;
use Shared\Service\Security\UserRepository;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class UserTotpCodeTest extends UnitTestCase
{
    // The SHA1 test vector of RFC 6238: the base32 secret of "12345678901234567890" gives 287082 at second 59.
    private const string SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    private UserRepository&MockInterface $userRepository;
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $this->userRepository = Mockery::mock(UserRepository::class);
        $totpFactory = new TotpFactory('WOO', 'WOO', [], new MockClock('@59'));

        $this->commandTester = new CommandTester(new UserTotpCode($this->userRepository, $totpFactory));
    }

    public function testExecuteShowsTheCurrentCode(): void
    {
        $user = new User();
        $user->setEmail('user@example.org');
        $user->setMfaToken(self::SECRET);
        $this->userRepository->expects('findOneBy')->with(['email' => 'user@example.org'])->andReturn($user);

        $this->commandTester->execute(['email' => 'user@example.org']);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
        self::assertStringContainsString('Code: 287082 (valid for another 1 seconds)', $this->commandTester->getDisplay());
    }

    public function testExecuteWithBareOnlyPrintsTheCode(): void
    {
        $user = new User();
        $user->setEmail('user@example.org');
        $user->setMfaToken(self::SECRET);
        $this->userRepository->expects('findOneBy')->with(['email' => 'user@example.org'])->andReturn($user);

        $this->commandTester->execute(['email' => 'user@example.org', '--bare' => true]);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode());
        self::assertSame("287082\n", $this->commandTester->getDisplay());
    }

    public function testExecuteWithBareWritesErrorsToStderr(): void
    {
        $this->userRepository->expects('findOneBy')->with(['email' => 'nobody@example.org'])->andReturnNull();

        $this->commandTester->execute(
            ['email' => 'nobody@example.org', '--bare' => true],
            ['capture_stderr_separately' => true],
        );

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertSame('', $this->commandTester->getDisplay());
        self::assertStringContainsString('User nobody@example.org not found.', $this->commandTester->getErrorOutput());
    }

    public function testExecuteFailsForAnUnknownUser(): void
    {
        $this->userRepository->expects('findOneBy')->with(['email' => 'nobody@example.org'])->andReturnNull();

        $this->commandTester->execute(['email' => 'nobody@example.org']);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString('User nobody@example.org not found.', $this->commandTester->getDisplay());
    }

    public function testExecuteFailsWithoutAToken(): void
    {
        $user = new User();
        $user->setEmail('user@example.org');
        $this->userRepository->expects('findOneBy')->with(['email' => 'user@example.org'])->andReturn($user);

        $this->commandTester->execute(['email' => 'user@example.org']);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString('has no 2fa token', $this->commandTester->getDisplay());
    }
}
