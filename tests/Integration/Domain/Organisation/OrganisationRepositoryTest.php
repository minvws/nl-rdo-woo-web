<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Organisation;

use Carbon\CarbonImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Organisation\OrganisationRepository;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;
use Shared\ValueObject\OrganisationPrefix;

use function strtolower;

class OrganisationRepositoryTest extends SharedWebTestCase
{
    use AdminApplication;

    public function testGetPaginated(): void
    {
        $organisationCount = $this->getFaker()->numberBetween(1, 5);
        OrganisationFactory::createMany($organisationCount);

        $result = self::fromContainer(OrganisationRepository::class)->getPaginated(100, null);

        self::assertCount($organisationCount, $result);
        self::assertContainsOnlyInstancesOf(Organisation::class, $result);
    }

    public function testFactoryCanOverrideCreatedAtWithoutEntitySetter(): void
    {
        $createdAt = CarbonImmutable::parse('2025-01-01');

        $organisation = OrganisationFactory::createOne(['createdAt' => $createdAt]);

        self::assertEquals($createdAt, $organisation->getCreatedAt());
    }

    public function testHasAny(): void
    {
        $repository = self::fromContainer(OrganisationRepository::class);

        self::assertFalse($repository->hasAny());

        OrganisationFactory::createMany(2);

        self::assertTrue($repository->hasAny());
    }

    public function testOldestReturnsNullWithoutOrganisations(): void
    {
        self::assertNull(self::fromContainer(OrganisationRepository::class)->oldest());
    }

    public function testOldest(): void
    {
        $repository = self::fromContainer(OrganisationRepository::class);

        OrganisationFactory::createOne(['createdAt' => CarbonImmutable::now()->subDay()]);
        $oldest = OrganisationFactory::createOne(['createdAt' => CarbonImmutable::now()->subWeek()]);
        OrganisationFactory::createOne(['createdAt' => CarbonImmutable::now()]);

        self::assertSame($oldest->getId()->toRfc4122(), $repository->oldest()?->getId()->toRfc4122());
    }

    public function testGetLimitedOrdersByCreatedAtAndAppliesLimit(): void
    {
        $repository = self::fromContainer(OrganisationRepository::class);

        self::assertCount(0, $repository->getLimited());

        $newest = OrganisationFactory::createOne(['createdAt' => CarbonImmutable::now()]);
        $oldest = OrganisationFactory::createOne(['createdAt' => CarbonImmutable::now()->subWeek()]);
        $middle = OrganisationFactory::createOne(['createdAt' => CarbonImmutable::now()->subDay()]);

        $toId = static fn (Organisation $organisation): string => $organisation->getId()->toRfc4122();

        self::assertSame(
            [$oldest->getId()->toRfc4122(), $middle->getId()->toRfc4122(), $newest->getId()->toRfc4122()],
            $repository->getLimited()->map($toId)->toArray(),
        );

        self::assertSame(
            [$oldest->getId()->toRfc4122(), $middle->getId()->toRfc4122()],
            $repository->getLimited(2)->map($toId)->toArray(),
        );
    }

    public function testCountOrganisationsWithUnnormalizedPrefix(): void
    {
        OrganisationFactory::createOne();
        $organisation = OrganisationFactory::createOne();

        self::fromContainer(EntityManagerInterface::class)->getConnection()->executeStatement(
            'UPDATE organisation SET prefix = :prefix WHERE id = :id',
            [
                'prefix' => $this->getFaker()->regexify('[a-z]{8}'),
                'id' => $organisation->getId()->toRfc4122(),
            ],
        );

        self::assertSame(1, self::fromContainer(OrganisationRepository::class)->countOrganisationsWithUnnormalizedPrefix());
    }

    public function testGetOrganisationsWithUnnormalizedPrefix(): void
    {
        $prefix = $this->getFaker()->regexify('[A-Z]{8}');
        $unnormalizedPrefix = strtolower($prefix);

        OrganisationFactory::createOne(['prefix' => OrganisationPrefix::create($prefix)]);
        $organisation = OrganisationFactory::createOne();

        self::fromContainer(EntityManagerInterface::class)->getConnection()->executeStatement(
            'UPDATE organisation SET prefix = :prefix WHERE id = :id',
            [
                'prefix' => $unnormalizedPrefix,
                'id' => $organisation->getId()->toRfc4122(),
            ],
        );

        self::assertSame(
            [
                [
                    'name' => $organisation->getName(),
                    'prefix' => $unnormalizedPrefix,
                    'normalized_prefix' => $prefix,
                    'collisions' => $prefix,
                ],
            ],
            self::fromContainer(OrganisationRepository::class)->getOrganisationsWithUnnormalizedPrefix(100),
        );
    }
}
