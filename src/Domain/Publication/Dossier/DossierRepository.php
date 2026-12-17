<?php

declare(strict_types=1);

namespace Shared\Domain\Publication\Dossier;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Shared\Domain\Department\Department;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Publication\Dossier\Type\DossierType;
use Shared\ValueObject\ExternalId;
use SortDirection;
use Symfony\Component\Uid\Uuid;
use Webmozart\Assert\Assert;

/**
 * @extends ServiceEntityRepository<AbstractDossier>
 */
class DossierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AbstractDossier::class);
    }

    /**
     * @param array<array-key, DossierStatus> $statuses
     * @param array<array-key, DossierType> $types
     */
    public function getDossiersForOrganisationQueryBuilder(
        Organisation $organisation,
        array $statuses,
        array $types,
    ): QueryBuilder {
        return $this->createQueryBuilder('dos')
            ->andWhere('dos.organisation = :organisation')->setParameter('organisation', $organisation)
            ->andWhere('dos.status IN (:statuses)')->setParameter('statuses', $statuses)
            ->andWhere('dos INSTANCE OF :types')->setParameter('types', $types);
    }

    public function findOneByDossierId(Uuid $dossierId): AbstractDossier
    {
        $qb = $this->createQueryBuilder('d')
            ->where('d.id = :dossierId')
            ->setParameter('dossierId', $dossierId);

        /** @var AbstractDossier */
        return $qb->getQuery()->getSingleResult();
    }

    public function findOneByPrefixAndDossierNumber(string $documentPrefix, string $dossierNumber): AbstractDossier
    {
        $qb = $this->createQueryBuilder('d')
            ->where('d.documentPrefix = :documentPrefix')
            ->andWhere('d.dossierNumber = :dossierNumber')
            ->setParameter('documentPrefix', $documentPrefix)
            ->setParameter('dossierNumber', $dossierNumber);

        /** @var AbstractDossier */
        return $qb->getQuery()->getSingleResult();
    }

    /**
     * @return array<array-key, AbstractDossier>
     */
    public function findDossiersPendingPublication(): array
    {
        $qb = $this->createQueryBuilder('d')
            ->where('d.status IN (:statuses)')
            ->setParameter('statuses', [
                DossierStatus::CONCEPT,
                DossierStatus::SCHEDULED,
                DossierStatus::PREVIEW,
            ]);

        return $qb->getQuery()->getResult();
    }

    public function remove(AbstractDossier $dossier): void
    {
        $this->getEntityManager()->remove($dossier);
        $this->getEntityManager()->flush();
    }

    /**
     * @return array<array-key, AbstractDossier>
     */
    public function getRecentDossiers(int $limit, ?Department $department): array
    {
        $qb = $this->createQueryBuilder('dos')
            ->where('dos.status = :status')
            ->setParameter('status', DossierStatus::PUBLISHED)
            ->orderBy('dos.publicationDate', SortDirection::Descending)
            ->setMaxResults($limit);

        if ($department instanceof Department) {
            $qb->innerJoin('dos.departments', 'dep')
                ->andWhere('dep = :department')
                ->setParameter('department', $department);
        }

        return $qb->getQuery()->getResult();
    }

    public function getAllDossierIdsQuery(): Query
    {
        return $this->createQueryBuilder('d')
            ->select('d.id')
            ->getQuery();
    }

    public function findByOrganisationAndExternalId(Organisation $organisation, ExternalId $externalId): ?AbstractDossier
    {
        /** @var ?AbstractDossier */
        return $this->createQueryBuilder('dossier')
            ->where('dossier.organisation = :organisation')
            ->setParameter('organisation', $organisation)
            ->andWhere('dossier.externalId = :externalId')
            ->setParameter('externalId', $externalId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function hasDossiers(Organisation $organisation): bool
    {
        return $this->createQueryBuilder('dossier')
            ->select('dossier.id')
            ->where('dossier.organisation = :organisation')
            ->setMaxResults(1)
            ->setParameter('organisation', $organisation)
            ->getQuery()
            ->getOneOrNullResult() !== null;
    }

    public function countDossiersWithoutSubject(): int
    {
        $count = $this->createQueryBuilder('dos')
            ->select('COUNT(dos.id)')
            ->where('dos.subject IS NULL')
            ->andWhere('dos.status <> :conceptStatus')
            ->setParameter('conceptStatus', DossierStatus::CONCEPT)
            ->getQuery()
            ->getSingleScalarResult();

        Assert::numeric($count);

        return (int) $count;
    }

    /**
     * @return array<int, AbstractDossier>
     */
    public function getDossiersWithoutSubject(int $limit): array
    {
        $dossiers = $this->createQueryBuilder('dos')
            ->where('dos.subject IS NULL')
            ->andWhere('dos.status <> :conceptStatus')
            ->setParameter('conceptStatus', DossierStatus::CONCEPT)
            ->orderBy('dos.documentPrefix')
            ->addOrderBy('dos.dossierNumber')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        Assert::allIsInstanceOf($dossiers, AbstractDossier::class);

        return $dossiers;
    }
}
