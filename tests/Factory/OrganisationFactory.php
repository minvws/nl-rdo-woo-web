<?php

declare(strict_types=1);

namespace Shared\Tests\Factory;

use DateTimeImmutable;
use Override;
use Shared\Domain\Organisation\Organisation;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Shared\ValueObject\OrganisationPrefix;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Organisation>
 */
final class OrganisationFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'createdAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'departments' => [DepartmentFactory::new()],
            'name' => self::faker()->text(255),
            'prefix' => OrganisationPrefix::create(
                'TEST-' . self::faker()->unique()->numerify('#####'),
            ),
            'updatedAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[Override]
    protected function initialize(): static
    {
        return $this->instantiateWith(TimestampableInstantiator::withCreatedAt());
    }

    public static function class(): string
    {
        return Organisation::class;
    }
}
