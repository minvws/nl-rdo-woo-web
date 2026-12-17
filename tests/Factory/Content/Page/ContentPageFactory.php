<?php

declare(strict_types=1);

namespace Shared\Tests\Factory\Content\Page;

use DateTimeImmutable;
use Override;
use Shared\Domain\Content\Page\ContentPage;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function substr;

/**
 * @extends PersistentObjectFactory<ContentPage>
 */
final class ContentPageFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ContentPage::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @return array<string,mixed>
     */
    protected function defaults(): array
    {
        return [
            'slug' => substr(self::faker()->unique()->slug(nbWords: 3), 0, 20),
            'title' => self::faker()->text(100),
            'content' => self::faker()->text(),
            'createdAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'updatedAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
        ];
    }

    #[Override]
    protected function initialize(): static
    {
        return $this->instantiateWith(TimestampableInstantiator::withCreatedAt());
    }
}
