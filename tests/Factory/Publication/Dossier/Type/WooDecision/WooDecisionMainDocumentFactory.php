<?php

declare(strict_types=1);

namespace Shared\Tests\Factory\Publication\Dossier\Type\WooDecision;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use ReflectionClass;
use Shared\Domain\Publication\Attachment\Enum\AttachmentLanguage;
use Shared\Domain\Publication\Dossier\Type\WooDecision\MainDocument\WooDecisionMainDocument;
use Shared\Service\Storage\StorageRootPathGenerator;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Foundry\TimestampableInstantiator;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function array_key_exists;
use function sprintf;

/**
 * @extends PersistentObjectFactory<WooDecisionMainDocument>
 */
final class WooDecisionMainDocumentFactory extends PersistentObjectFactory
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
            'dossier' => WooDecisionFactory::new(),
            'fileInfo' => FileInfoFactory::new(),
            'formalDate' => self::faker()->plainDate(),
            'grounds' => self::faker()->optional(default: [])->words(),
            'internalReference' => self::faker()->optional(default: '')->words(asText: true),
            'language' => self::faker()->randomElement(AttachmentLanguage::cases()),
            'type' => self::faker()->randomElement(WooDecisionMainDocument::getAllowedTypes()),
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
            ->afterInstantiate(function (WooDecisionMainDocument $document, array $attributes): void {
                $document
                    ->getFileInfo()
                    ->setPath(sprintf(
                        '%s/%s',
                        $this->storageRootPathGenerator->fromUuid($document->getId()),
                        $document->getFileInfo()->getName(),
                    ));

                if (array_key_exists('overwrite_id', $attributes)) {
                    $this->entityManager->detach($document);

                    $reflection = new ReflectionClass($document);
                    $property = $reflection->getProperty('id');
                    $property->setValue($document, $attributes['overwrite_id']);

                    $this->entityManager->persist($document);
                }
            });
    }

    public static function class(): string
    {
        return WooDecisionMainDocument::class;
    }
}
