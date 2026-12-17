<?php

declare(strict_types=1);

namespace Admin\Tests\Unit\Domain\Authentication;

use Admin\Domain\Authentication\UserService;
use Minvws\HorseBattery\PasswordGenerator;
use Mockery;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Shared\Service\Security\AssignableRoles;
use Shared\Service\Security\Event\UserDisableEvent;
use Shared\Service\Security\Event\UserEnableEvent;
use Shared\Service\Security\Event\UserResetEvent;
use Shared\Service\Security\Event\UserUpdatedEvent;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\UserRepository;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Uid\Uuid;

class UserServiceTest extends UnitTestCase
{
    private UserRepository&MockInterface $userRepository;
    private UserPasswordHasherInterface&MockInterface $passwordHasher;
    private TotpAuthenticatorInterface&MockInterface $totp;
    private LoggerInterface&MockInterface $logger;
    private EventDispatcherInterface&MockInterface $eventDispatcher;
    private TokenStorageInterface&MockInterface $tokenStorage;
    private PasswordGenerator&MockInterface $passwordGenerator;
    private AssignableRoles&MockInterface $assignableRoles;
    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = Mockery::mock(UserRepository::class);
        $this->passwordHasher = Mockery::mock(UserPasswordHasherInterface::class);
        $this->totp = Mockery::mock(TotpAuthenticatorInterface::class);
        $this->logger = Mockery::mock(LoggerInterface::class);
        $this->eventDispatcher = Mockery::mock(EventDispatcherInterface::class);
        $this->tokenStorage = Mockery::mock(TokenStorageInterface::class);
        $this->passwordGenerator = Mockery::mock(PasswordGenerator::class);
        $this->assignableRoles = Mockery::mock(AssignableRoles::class);

        $this->service = new UserService(
            $this->userRepository,
            $this->passwordHasher,
            $this->totp,
            $this->logger,
            $this->tokenStorage,
            $this->eventDispatcher,
            $this->passwordGenerator,
            $this->assignableRoles,
        );
    }

    public function testGet2faQrCodeImage(): void
    {
        $user = Mockery::mock(User::class);
        $this->totp->expects('getQRContent')->with($user)->andReturn('fooBar');

        $this->assertMatchesTextSnapshot($this->service->get2faQrCodeImage($user));
    }

    public function testUpdateRoles(): void
    {
        $roles = [
            $this->getFaker()->randomEnum(Role::class)->value,
            $this->getFaker()->randomEnum(Role::class)->value,
        ];

        $oldUser = Mockery::mock(User::class);

        $updatedUser = Mockery::mock(User::class);
        $updatedUser->expects('getId')->andReturn(Uuid::v6());
        $updatedUser->expects('getRoles')->andReturn([]);
        $updatedUser->expects('setRoles')->with($roles);

        $actor = Mockery::mock(User::class);

        $this->assignableRoles->expects('getRoles')->andReturn($roles);

        $this->userRepository->expects('save')->with($updatedUser, true);

        $this->logger->expects('log')->with('info', 'User roles updated', Mockery::any());

        $this->eventDispatcher->expects('dispatch')->with(Mockery::on(
            static function (UserUpdatedEvent $event) use ($oldUser, $updatedUser, $actor): bool {
                self::assertEquals($oldUser, $event->oldUser);
                self::assertEquals($updatedUser, $event->updatedUser);
                self::assertEquals($actor, $event->actor);

                return true;
            },
        ));

        $this->service->updateRoles($actor, $oldUser, $updatedUser, $roles);
    }

    public function testDisable(): void
    {
        $user = Mockery::mock(User::class);
        $actor = Mockery::mock(User::class);

        $user->expects('setEnabled')->with(false);
        $this->userRepository->expects('save')->with($user, true);

        $this->eventDispatcher->expects('dispatch')->with(Mockery::on(
            static function (UserDisableEvent $event) use ($user, $actor): bool {
                self::assertEquals($user, $event->user);
                self::assertEquals($actor, $event->actor);

                return true;
            },
        ));

        $this->service->disable($user, $actor);
    }

    public function testEnable(): void
    {
        $user = Mockery::mock(User::class);
        $actor = Mockery::mock(User::class);

        $user->expects('setEnabled')->with(true);
        $this->userRepository->expects('save')->with($user, true);

        $this->eventDispatcher->expects('dispatch')->with(Mockery::on(
            static function (UserEnableEvent $event) use ($user, $actor): bool {
                self::assertEquals($user, $event->user);
                self::assertEquals($actor, $event->actor);

                return true;
            },
        ));

        $this->service->enable($user, $actor);
    }

    public function testSetCredentials(): void
    {
        $userId = Uuid::v6();
        $user = Mockery::mock(User::class);
        $user->expects('setPassword')->with('hash');
        $user->expects('setChangepwd')->with(false);
        $user->expects('setMfaToken')->with('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ');
        $user->expects('getId')->andReturn($userId);

        $this->passwordHasher->expects('hashPassword')->with($user, 'password')->andReturn('hash');
        $this->userRepository->expects('save')->with($user, true);
        $this->logger->expects('info')->with('User credentials set', ['user' => $userId]);
        $this->tokenStorage->expects('getToken')->andReturnNull();
        $this->eventDispatcher->expects('dispatch')
            ->with(Mockery::on(
                static function (UserResetEvent $event) use ($user): bool {
                    self::assertEquals($user, $event->user);
                    self::assertNull($event->actor);
                    self::assertTrue($event->resetPassword);
                    self::assertTrue($event->resetTwoFactorAuth);

                    return true;
                },
            ));

        $this->service->setCredentials($user, 'password', 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ');
    }

    public function testSetCredentialsKeepsTheTotpSecret(): void
    {
        $user = Mockery::mock(User::class);
        $user->expects('setPassword')->with('hash');
        $user->expects('setChangepwd')->with(false);
        $user->expects('setMfaToken')->never();
        $user->expects('getId')->andReturn(Uuid::v6());

        $this->passwordHasher->expects('hashPassword')->with($user, 'password')->andReturn('hash');
        $this->userRepository->expects('save')->with($user, true);
        $this->logger->expects('info');
        $this->tokenStorage->expects('getToken')->andReturnNull();
        $this->eventDispatcher->expects('dispatch')
            ->with(Mockery::on(static fn (UserResetEvent $event): bool => ! $event->resetTwoFactorAuth));

        $this->service->setCredentials($user, 'password');
    }

    public function testResetPassword(): void
    {
        $password = 'foo';
        $passwordHash = 'bar';
        $userId = Uuid::v6();

        $user = Mockery::mock(User::class);
        $user->expects('setPassword')
            ->with($passwordHash);
        $user->expects('setChangepwd')
            ->with(true);
        $user->expects('getId')
            ->andReturn($userId);

        $this->passwordGenerator->expects('generate')
            ->with(4)
            ->andReturn($password);

        $this->passwordHasher->expects('hashPassword')
            ->with($user, $password)
            ->andReturn($passwordHash);

        $this->userRepository->expects('save')
            ->with($user, true);

        $this->logger->expects('info')
            ->with('User password reset', [
                'user' => $userId,
            ]);

        $actor = Mockery::mock(User::class);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')
            ->andReturn($actor);

        $this->tokenStorage->expects('getToken')
            ->andReturn($token);

        $this->eventDispatcher->expects('dispatch')
            ->with(Mockery::on(
                static function (UserResetEvent $event) use ($user, $actor): bool {
                    self::assertEquals($user, $event->user);
                    self::assertEquals($actor, $event->actor);
                    self::assertTrue($event->resetPassword);
                    self::assertFalse($event->resetTwoFactorAuth);

                    return true;
                },
            ));

        $this->service->resetPassword($user);
    }

    public function testResetTwoFactorAuth(): void
    {
        $totpSecret = $this->getFaker()->slug(1);
        $totpRecoveryCode = $this->getFaker()->slug(1);
        $userId = Uuid::v6();

        $user = Mockery::mock(User::class);
        $user->expects('setMfaToken')
            ->with($totpSecret);
        $user->expects('setMfaRecovery')
            ->with([
                $totpRecoveryCode,
                $totpRecoveryCode,
                $totpRecoveryCode,
                $totpRecoveryCode,
                $totpRecoveryCode,
            ]);
        $user->expects('getId')
            ->andReturn($userId);

        $this->totp->expects('generateSecret')
            ->andReturn($totpSecret);

        $this->passwordGenerator->expects('generate')
            ->times(5)
            ->with(4)
            ->andReturn($totpRecoveryCode);

        $this->userRepository->expects('save')
            ->with($user, true);

        $this->logger->expects('info')
            ->with('User two factor auth reset', [
                'user' => $userId,
            ]);

        $actor = Mockery::mock(User::class);
        $token = Mockery::mock(TokenInterface::class);
        $token->expects('getUser')
            ->andReturn($actor);

        $this->tokenStorage->expects('getToken')
            ->andReturn($token);

        $this->eventDispatcher->expects('dispatch')
            ->with(Mockery::on(
                static function (UserResetEvent $event) use ($user, $actor): bool {
                    self::assertEquals($user, $event->user);
                    self::assertEquals($actor, $event->actor);
                    self::assertFalse($event->resetPassword);
                    self::assertTrue($event->resetTwoFactorAuth);

                    return true;
                },
            ));

        $this->service->resetTwoFactorAuth($user);
    }
}
