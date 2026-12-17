<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

readonly class EntityCountComparisons
{
    /**
     * @param list<DossierCountComparison> $dossierCountComparisons
     * @param list<SubtypeCountComparison> $subtypeCountComparisons
     */
    public function __construct(
        public array $dossierCountComparisons,
        public array $subtypeCountComparisons,
        public CountComparison $subjectCountComparison,
    ) {
    }
}
