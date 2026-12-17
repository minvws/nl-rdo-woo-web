<?php

declare(strict_types=1);

namespace Shared\Domain\Publication\Dossier\Admin;

use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use Shared\Domain\Department\Department;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\DossierType;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;

class DossierQueryConditions
{
    public function filterOnStatuses(QueryBuilder $queryBuilder, DossierStatus ...$statuses): void
    {
        $queryBuilder
            ->andWhere($queryBuilder->expr()->in('dos.status', ':statuses'))->setParameter('statuses', $statuses);
    }

    public function filterOnActionRequired(QueryBuilder $queryBuilder, DossierActionRequiredFilter ...$filters): void
    {
        $dossierConditions = $queryBuilder->expr()->orX();
        $documentConditions = $queryBuilder->expr()->orX();

        foreach ($filters as $filter) {
            match ($filter) {
                DossierActionRequiredFilter::INCOMPLETE => $dossierConditions->add('dos.completed = false'),
                DossierActionRequiredFilter::UPLOAD_REQUIRED => $documentConditions->add($this->uploadRequired($queryBuilder)),
                DossierActionRequiredFilter::WITHDRAWN => $documentConditions->add('doc_action.withdrawn = true'),
                DossierActionRequiredFilter::SUSPENDED => $documentConditions->add('doc_action.suspended = true'),
            };
        }

        if ($documentConditions->count() > 0) {
            $dossierConditions->add($queryBuilder->expr()->exists(
                $this->createDocumentSubquery($queryBuilder, $documentConditions),
            ));
        }

        if ($dossierConditions->count() > 0) {
            $queryBuilder->andWhere($dossierConditions);
        }
    }

    public function filterOnTypes(QueryBuilder $queryBuilder, DossierType ...$types): void
    {
        $queryBuilder
            ->andWhere('dos INSTANCE OF :typeFilters')->setParameter('typeFilters', $types);
    }

    public function filterOnDepartments(QueryBuilder $queryBuilder, Department ...$departments): void
    {
        $queryBuilder
            ->innerJoin('dos.departments', 'dep')
            ->andWhere($queryBuilder->expr()->in('dep.id', ':departments'))->setParameter('departments', $departments);
    }

    private function uploadRequired(QueryBuilder $queryBuilder): string
    {
        $queryBuilder->setParameter('publicJudgements', Judgement::atLeastPartialPublicValues());

        return 'doc_action.fileInfo.uploaded = false
            AND doc_action.withdrawn = false
            AND doc_action.suspended = false
            AND doc_action.judgement IN (:publicJudgements)';
    }

    private function createDocumentSubquery(QueryBuilder $queryBuilder, Orx $documentConditions): string
    {
        return $queryBuilder->getEntityManager()->createQueryBuilder()
            ->select('1')
            ->from(Document::class, 'doc_action')
            ->innerJoin('doc_action.dossiers', 'dos_action')
            ->where('dos_action.id = dos.id')
            ->andWhere($documentConditions)
            ->getDQL();
    }
}
