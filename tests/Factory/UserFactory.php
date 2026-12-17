<?php

declare(strict_types=1);

namespace Shared\Tests\Factory;

use DateTimeImmutable;
use Override;
use Shared\Service\Security\Role;
use Shared\Service\Security\User;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function sprintf;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     */
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    public function asTenantAdmin(): self
    {
        return $this->with([
            'roles' => [Role::TENANT_ADMIN->value],
        ]);
    }

    public function asOrganisationAdmin(): self
    {
        return $this->with([
            'roles' => [Role::ORGANISATION_ADMIN->value],
        ]);
    }

    public function asDossierAdmin(): self
    {
        return $this->with([
            'roles' => [Role::DOSSIER_ADMIN->value],
        ]);
    }

    public function asViewAccess(): self
    {
        return $this->with([
            'roles' => [Role::VIEW_ACCESS->value],
        ]);
    }

    public function asContentAdmin(): self
    {
        return $this->with([
            'roles' => [Role::CONTENT_ADMIN->value],
        ]);
    }

    public function asPlatformAdmin(): self
    {
        return $this->with([
            'roles' => [Role::PLATFORM_ADMIN->value],
        ]);
    }

    public function isEnabled(): self
    {
        return $this->with([
            'enabled' => true,
            'changepwd' => false,
        ]);
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'changepwd' => self::faker()->boolean(),
            'createdAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'email' => sprintf('%s@example.local', self::faker()->uuid()),
            'enabled' => self::faker()->boolean(),
            'name' => self::faker()->name(),
            'organisation' => OrganisationFactory::new(),
            'password' => self::faker()->words(asText: true),
            'roles' => [],
            'updatedAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[Override]
    protected function initialize(): static
    {
        return $this
            ->instantiateWith(TimestampableInstantiator::withCreatedAt())
            ->afterInstantiate(function (User $user): void {
                $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPassword()));
            });
    }

    public static function class(): string
    {
        return User::class;
    }
}
