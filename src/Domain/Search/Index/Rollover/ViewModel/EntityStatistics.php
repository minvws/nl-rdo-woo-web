<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

readonly class EntityStatistics
{
    /**
     * @param list<DossierStatistics> $dossierStatistics
     * @param list<SubtypeStatistics> $subtypeStatistics
     */
    public function __construct(
        public array $dossierStatistics,
        public DossierStatistics $totalDossierStatistics,
        public array $subtypeStatistics,
        public CountStatistics $subjectCountStatistics,
    ) {
    }
}
