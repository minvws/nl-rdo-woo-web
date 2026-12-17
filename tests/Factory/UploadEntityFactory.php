<?php

declare(strict_types=1);

namespace Shared\Tests\Factory;

use Override;
use Shared\Domain\Upload\UploadEntity;
use Shared\Service\Uploader\UploadGroupId;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Symfony\Component\HttpFoundation\InputBag;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function sprintf;

/**
 * @extends PersistentObjectFactory<UploadEntity>
 */
final class UploadEntityFactory extends PersistentObjectFactory
{
    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'user' => UserFactory::new(),
            'uploadId' => sprintf('file-%s', self::faker()->uuid()),
            'uploadGroupId' => UploadGroupId::WOO_DECISION_DOCUMENTS,
            'context' => new InputBag(),
        ];
    }

    #[Override]
    protected function initialize(): static
    {
        return $this->instantiateWith(TimestampableInstantiator::withCreatedAt());
    }

    public static function class(): string
    {
        return UploadEntity::class;
    }
}
