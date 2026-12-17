<?php

declare(strict_types=1);

namespace Shared\Tests\Factory;

use DateTimeImmutable;
use Override;
use Shared\Domain\Department\Department;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Webmozart\Assert\Assert;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function sprintf;

/**
 * @extends PersistentObjectFactory<Department>
 */
final class DepartmentFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        $name = self::faker()->unique()->words(nb: 6, asText: true);
        Assert::string($name);

        return [
            'name' => sprintf('%s %s', $name, 'Department'),
            'shortTag' => self::faker()->unique()->word(),
            'slug' => self::faker()->unique()->slug(3),
            'public' => true,
            'createdAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'updatedAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'fileInfo' => FileInfoFactory::new(),
            'feedbackContent' => null,
            'responsibilityContent' => null,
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
        return Department::class;
    }
}
