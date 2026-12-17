<?php

declare(strict_types=1);

namespace Shared\Tests\Factory\Publication\Dossier\Type\Covenant;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use ReflectionClass;
use Shared\Domain\Publication\Attachment\Enum\AttachmentLanguage;
use Shared\Domain\Publication\Dossier\Type\Covenant\CovenantAttachment;
use Shared\Service\Storage\StorageRootPathGenerator;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function array_key_exists;
use function sprintf;

/**
 * @extends PersistentObjectFactory<CovenantAttachment>
 */
final class CovenantAttachmentFactory extends PersistentObjectFactory
{
    public function __construct(
        private readonly StorageRootPathGenerator $storageRootPathGenerator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'createdAt' => DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'dossier' => CovenantFactory::new(),
            'fileInfo' => FileInfoFactory::new(),
            'formalDate' => self::faker()->plainDate(),
            'type' => self::faker()->randomElement(CovenantAttachment::getAllowedTypes()),
            'internalReference' => self::faker()->optional(default: '')->words(asText: true),
            'language' => self::faker()->randomElement(AttachmentLanguage::cases()),
            'grounds' => self::faker()->optional(default: [])->words(),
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
            ->afterInstantiate(function (CovenantAttachment $attachment, array $attributes): void {
                $attachment
                    ->getFileInfo()
                    ->setPath(sprintf(
                        '%s/%s',
                        $this->storageRootPathGenerator->fromUuid($attachment->getId()),
                        $attachment->getFileInfo()->getName(),
                    ));

                if (array_key_exists('overwrite_id', $attributes)) {
                    $this->entityManager->detach($attachment);

                    $reflection = new ReflectionClass($attachment);
                    $property = $reflection->getProperty('id');
                    $property->setValue($attachment, $attributes['overwrite_id']);

                    $this->entityManager->persist($attachment);
                }
            });
    }

    public static function class(): string
    {
        return CovenantAttachment::class;
    }
}
