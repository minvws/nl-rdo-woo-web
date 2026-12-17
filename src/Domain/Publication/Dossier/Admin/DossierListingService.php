<?php

declare(strict_types=1);

namespace Shared\Domain\Publication\Dossier\Admin;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\QueryBuilder;
use Shared\Domain\Department\Department;
use Shared\Domain\Publication\Dossier\DossierRepository;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\DossierType;
use Shared\Domain\Publication\Dossier\Type\DossierTypeConfigInterface;
use Shared\Domain\Publication\Dossier\Type\DossierTypeManager;
use Shared\Service\Security\Authorization\AuthorizationMatrix;
use Shared\Service\Security\Authorization\AuthorizationMatrixFilter;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webmozart\Assert\Assert;

use function array_map;
use function array_merge;
use function count;
use function strnatcmp;
use function usort;

readonly class DossierListingService
{
    public function __construct(
        private DossierRepository $dossierRepository,
        private AuthorizationMatrix $authorizationMatrix,
        private DossierTypeManager $dossierTypeManager,
        private DossierQueryConditions $queryConditions,
        private TranslatorInterface $translator,
    ) {
    }

    public function getFilteredListingQuery(?DossierFilterParameters $filterParameters): QueryBuilder
    {
        $queryBuilder = $this->dossierRepository->getDossiersForOrganisationQueryBuilder(
            organisation: $this->authorizationMatrix->getActiveOrganisation(),
            statuses: $this->getAllowedStatuses(),
            types: $this->getAvailableTypes(),
        );

        if (! $filterParameters instanceof DossierFilterParameters) {
            return $queryBuilder;
        }

        if (count($filterParameters->statuses) > 0) {
            $this->queryConditions->filterOnStatuses(
                $queryBuilder,
                ...$filterParameters->statuses,
            );
        }

        if (count($filterParameters->actionRequired) > 0) {
            $this->queryConditions->filterOnActionRequired(
                $queryBuilder,
                ...$filterParameters->actionRequired,
            );
        }

        if (count($filterParameters->types) > 0) {
            $this->queryConditions->filterOnTypes(
                $queryBuilder,
                ...$filterParameters->types,
            );
        }

        if ($filterParameters->departments instanceof ArrayCollection && ! $filterParameters->departments->isEmpty()) {
            $departments = $filterParameters->departments->toArray();
            Assert::allIsInstanceOf($departments, Department::class);

            $this->queryConditions->filterOnDepartments($queryBuilder, ...$departments);
        }

        return $queryBuilder;
    }

    /**
     * @return array<array-key, DossierStatus>
     */
    public function getAllowedStatuses(): array
    {
        $statuses = [];

        if ($this->authorizationMatrix->hasFilter('dossier', 'read', AuthorizationMatrixFilter::PUBLISHED_DOSSIERS)) {
            $statuses = array_merge($statuses, DossierStatus::nonConceptCases());
        }

        if ($this->authorizationMatrix->hasFilter('dossier', 'read', AuthorizationMatrixFilter::UNPUBLISHED_DOSSIERS)) {
            $statuses = array_merge($statuses, DossierStatus::conceptCases());
        }

        return $statuses;
    }

    /**
     * @return array<array-key, DossierType>
     */
    public function getAvailableTypes(): array
    {
        return array_map(
            static fn (DossierTypeConfigInterface $config) => $config->getDossierType(),
            $this->dossierTypeManager->getAvailableConfigs(),
        );
    }

    /**
     * @return array<array-key, DossierType>
     */
    public function getAvailableTypesOrderedByName(): array
    {
        $types = $this->getAvailableTypes();

        usort(
            $types,
            fn (DossierType $a, DossierType $b): int => strnatcmp($a->trans($this->translator), $b->trans($this->translator)),
        );

        return $types;
    }
}
