<?php

declare(strict_types=1);

namespace Shared\Domain\Organisation;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\ParameterType;
use Doctrine\Persistence\ManagerRegistry;
use Shared\Repository\PaginationQueryBuilder;
use SortDirection;
use Webmozart\Assert\Assert;

/**
 * @extends ServiceEntityRepository<Organisation>
 */
class OrganisationRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly PaginationQueryBuilder $paginationQueryBuilder,
    ) {
        parent::__construct($registry, Organisation::class);
    }

    /**
     * @return list<Organisation>
     */
    public function getPaginated(int $itemsPerPage, ?string $cursor): array
    {
        /** @var list<Organisation> */
        return $this->paginationQueryBuilder
            ->getPaginated(Organisation::class, $itemsPerPage, $cursor)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<array-key, Organisation>
     */
    public function getAllSortedByName(): array
    {
        return $this->createQueryBuilder('o')
            ->orderBy('o.name', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function hasAny(): bool
    {
        return $this->createQueryBuilder('o')
            ->select('o.id')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult() !== null;
    }

    public function oldest(): ?Organisation
    {
        $result = $this->createQueryBuilder('o')
            ->setMaxResults(1)
            ->orderBy('o.createdAt', SortDirection::Ascending)
            ->getQuery()
            ->getOneOrNullResult();

        Assert::nullOrIsInstanceOf($result, Organisation::class);

        return $result;
    }

    /**
     * @return ArrayCollection<array-key,Organisation>
     */
    public function getLimited(int $limit = 100): ArrayCollection
    {
        $result = $this->createQueryBuilder('o')
            ->setMaxResults($limit)
            ->orderBy('o.createdAt', SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        Assert::allIsInstanceOf($result, Organisation::class);

        return new ArrayCollection($result);
    }

    public function save(Organisation $organisation, bool $flush = false): void
    {
        $this->getEntityManager()->persist($organisation);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countOrganisationsWithUnnormalizedPrefix(): int
    {
        $count = $this->getEntityManager()->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM organisation WHERE prefix <> upper(trim(prefix))',
        );

        Assert::numeric($count);

        return (int) $count;
    }

    /**
     * @return list<array{name: string, prefix: string, normalized_prefix: string, collisions: ?string}>
     */
    public function getOrganisationsWithUnnormalizedPrefix(int $limit): array
    {
        /** @var list<array{name: string, prefix: string, normalized_prefix: string, collisions: ?string}> $rows */
        $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            "SELECT
                o.name,
                o.prefix,
                upper(trim(o.prefix)) AS normalized_prefix,
                (
                    SELECT string_agg(other.prefix, ', ' ORDER BY other.prefix)
                    FROM organisation other
                    WHERE other.id <> o.id
                    AND upper(trim(other.prefix)) = upper(trim(o.prefix))
                ) AS collisions
            FROM organisation o
            WHERE o.prefix <> upper(trim(o.prefix))
            ORDER BY o.name
            LIMIT :limit",
            ['limit' => $limit],
            ['limit' => ParameterType::INTEGER],
        );

        return $rows;
    }
}
