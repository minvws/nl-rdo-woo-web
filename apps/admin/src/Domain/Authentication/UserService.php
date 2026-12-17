<?php

declare(strict_types=1);

namespace Admin\Domain\Authentication;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use MinVWS\AuditLogger\Contracts\LoggableUser;
use Minvws\HorseBattery\Exception\WordCountTooShort;
use Minvws\HorseBattery\PasswordGenerator;
use Psr\Log\LoggerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use SensitiveParameter;
use Shared\Domain\Organisation\Organisation;
use Shared\Service\Security\AssignableRoles;
use Shared\Service\Security\Event\UserCreatedEvent;
use Shared\Service\Security\Event\UserDisableEvent;
use Shared\Service\Security\Event\UserEnableEvent;
use Shared\Service\Security\Event\UserResetEvent;
use Shared\Service\Security\Event\UserUpdatedEvent;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Service\Security\UserRepository;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Webmozart\Assert\Assert;

use function array_diff;
use function array_merge;
use function mb_convert_case;
use function mb_detect_encoding;

use const MB_CASE_LOWER;

readonly class UserService
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private TotpAuthenticatorInterface $totp,
        private LoggerInterface $logger,
        private TokenStorageInterface $tokenStorage,
        private EventDispatcherInterface $eventDispatcher,
        private PasswordGenerator $passwordGenerator,
        private AssignableRoles $assignableRoles,
    ) {
    }

    public function resetPassword(User $user): string
    {
        $plainPassword = $this->passwordGenerator->generate(4);
        $hash = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hash);
        $user->setChangepwd(true);

        $this->userRepository->save($user, true);

        $this->logger->info('User password reset', [
            'user' => $user->getId(),
        ]);

        $actor = $this->tokenStorage->getToken()?->getUser();
        Assert::nullOrIsInstanceOf($actor, User::class);

        $this->eventDispatcher->dispatch(
            new UserResetEvent(
                user: $user,
                actor: $actor,
                resetPassword: true,
                resetTwoFactorAuth: false,
            ),
        );

        return $plainPassword;
    }

    public function resetTwoFactorAuth(User $user): void
    {
        $secret = $this->totp->generateSecret();
        $user->setMfaToken($secret);

        $recoveryCodes = [];
        for ($i = 0; $i !== 5; $i++) {
            $recoveryCodes[] = $this->passwordGenerator->generate(4);
        }
        $user->setMfaRecovery($recoveryCodes);

        $this->userRepository->save($user, true);

        $this->logger->info('User two factor auth reset', [
            'user' => $user->getId(),
        ]);

        $actor = $this->tokenStorage->getToken()?->getUser();
        Assert::nullOrIsInstanceOf($actor, User::class);

        $this->eventDispatcher->dispatch(
            new UserResetEvent(
                user: $user,
                actor: $actor,
                resetPassword: false,
                resetTwoFactorAuth: true,
            ),
        );
    }

    public function setCredentials(
        User $user,
        #[SensitiveParameter] string $plainPassword,
        #[SensitiveParameter] ?string $totpSecret = null,
    ): void {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setChangepwd(false);
        if ($totpSecret !== null) {
            $user->setMfaToken($totpSecret);
        }

        $this->userRepository->save($user, true);

        $this->logger->info('User credentials set', [
            'user' => $user->getId(),
        ]);

        $actor = $this->tokenStorage->getToken()?->getUser();
        Assert::nullOrIsInstanceOf($actor, User::class);

        $this->eventDispatcher->dispatch(
            new UserResetEvent(
                user: $user,
                actor: $actor,
                resetPassword: true,
                resetTwoFactorAuth: $totpSecret !== null,
            ),
        );
    }

    /**
     * @param array<array-key, value-of<Role>> $roles
     *
     * @return array{plainPassword: string, user: User}
     *
     * @throws WordCountTooShort
     * @throws UniqueConstraintViolationException
     */
    public function createUser(string $name, string $email, array $roles, Organisation $organisation): array
    {
        // Canonicalize email address
        $encoding = mb_detect_encoding($email);
        $email = $encoding
            ? mb_convert_case($email, MB_CASE_LOWER, $encoding)
            : mb_convert_case($email, MB_CASE_LOWER);

        $user = new User();
        $user->setEmail($email);
        $user->setName($name);
        $user->setOrganisation($organisation);

        $plainPassword = $this->passwordGenerator->generate(4);
        $hash = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hash);

        $secret = $this->totp->generateSecret();
        $user->setMfaToken($secret);

        $recoveryCodes = [];
        for ($i = 0; $i != 5; $i++) {
            $recoveryCodes[] = $this->passwordGenerator->generate(4);
        }
        $user->setMfaRecovery($recoveryCodes);

        $user->setEnabled(true);
        $user->setRoles($roles);
        $user->setChangepwd(true);  // User must change password on first login

        $this->userRepository->save($user, true);

        $this->logger->log('info', 'User created', [
            'user' => $user->getId(),
            'roles' => $roles,
        ]);

        $actor = $this->tokenStorage->getToken()?->getUser();
        Assert::nullOrIsInstanceOf($actor, User::class);

        $this->eventDispatcher->dispatch(
            new UserCreatedEvent(
                user: $user,
                actor: $actor,
                roles: $roles,
            ),
        );

        return [
            'plainPassword' => $plainPassword,
            'user' => $user,
        ];
    }

    public function get2faQrCode(User $user): string
    {
        return $this->totp->getQRContent($user);
    }

    public function get2faQrCodeImage(User $user): string
    {
        $qrContent = $this->totp->getQRContent($user);
        $builder = new Builder(
            writerOptions: [PngWriter::WRITER_OPTION_NUMBER_OF_COLORS => null],
            data: $qrContent,
        );

        return $builder->build()->getDataUri();
    }

    /**
     * This will update the roles of the target user. However, it will mask roles that
     * the current user (actor) is not allowed to modify.
     *
     * @param array<array-key, value-of<Role>> $roles
     */
    public function updateRoles(LoggableUser $actor, User $oldUser, User $target, array $roles, ?Organisation $organisation = null): void
    {
        // any roles that the user cannot modify (ie: not in the allowed roles), will be just added
        // to the roles as-is. This will effectively mask the roles that the actor is not allowed to
        // modify.
        $roles = array_merge($roles, array_diff($target->getRoles(), $this->assignableRoles->getRoles()));

        $target->setRoles($roles);
        if ($organisation instanceof Organisation) {
            $target->setOrganisation($organisation);
        }
        $this->userRepository->save($target, true);

        $this->logger->log('info', 'User roles updated', [
            'user' => $target->getId(),
            'roles' => $roles,
        ]);

        $this->eventDispatcher->dispatch(
            new UserUpdatedEvent(
                oldUser: $oldUser,
                updatedUser: $target,
                actor: $actor,
            ),
        );
    }

    public function disable(User $user, LoggableUser $actor): void
    {
        $user->setEnabled(false);
        $this->userRepository->save($user, true);

        $this->eventDispatcher->dispatch(
            new UserDisableEvent(
                user: $user,
                actor: $actor,
            ),
        );
    }

    public function enable(User $user, LoggableUser $actor): void
    {
        $user->setEnabled(true);
        $this->userRepository->save($user, true);

        $this->eventDispatcher->dispatch(
            new UserEnableEvent(
                user: $user,
                actor: $actor,
            ),
        );
    }
}
