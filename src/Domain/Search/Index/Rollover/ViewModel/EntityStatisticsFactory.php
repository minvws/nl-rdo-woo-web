<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

use Shared\Domain\Search\Index\Rollover\CountComparison;
use Shared\Domain\Search\Index\Rollover\DossierCountComparison;
use Shared\Domain\Search\Index\Rollover\EntityCountComparisons;
use Shared\Twig\Components\Admin\Severity;
use Symfony\Component\Translation\TranslatableMessage;

readonly class EntityStatisticsFactory
{
    public function makeEntityStatistics(
        EntityCountComparisons $entityCountComparisons,
        IndexingQueueStatus $indexingQueueStatus,
    ): EntityStatistics {
        $dossierStatistics = [];
        foreach ($entityCountComparisons->dossierCountComparisons as $dossierCountComparison) {
            $dossierStatistics[] = new DossierStatistics(
                $dossierCountComparison->type,
                $dossierCountComparison->concept,
                $dossierCountComparison->scheduled,
                $dossierCountComparison->public,
                $this->makeCountStatistics($dossierCountComparison->countComparison, $indexingQueueStatus),
            );
        }

        $subtypeStatistics = [];
        foreach ($entityCountComparisons->subtypeCountComparisons as $subtypeCountComparison) {
            $subtypeStatistics[] = new SubtypeStatistics(
                $subtypeCountComparison->subtypeGroup,
                $this->makeCountStatistics($subtypeCountComparison->objectCountComparison, $indexingQueueStatus),
                $this->makeCountStatistics($subtypeCountComparison->pageCountComparison, $indexingQueueStatus),
            );
        }

        return new EntityStatistics(
            $dossierStatistics,
            $this->makeTotalDossierStatistics($entityCountComparisons->dossierCountComparisons, $indexingQueueStatus),
            $subtypeStatistics,
            $this->makeCountStatistics($entityCountComparisons->subjectCountComparison, $indexingQueueStatus),
        );
    }

    /**
     * @param list<DossierCountComparison> $dossierCountComparisons
     */
    private function makeTotalDossierStatistics(
        array $dossierCountComparisons,
        IndexingQueueStatus $indexingQueueStatus,
    ): DossierStatistics {
        $concept = 0;
        $scheduled = 0;
        $public = 0;
        $total = 0;
        $excluded = 0;
        $actual = 0;

        foreach ($dossierCountComparisons as $dossierCountComparison) {
            $concept += $dossierCountComparison->concept;
            $scheduled += $dossierCountComparison->scheduled;
            $public += $dossierCountComparison->public;
            $total += $dossierCountComparison->countComparison->total;
            $excluded += $dossierCountComparison->countComparison->excluded;
            $actual += $dossierCountComparison->countComparison->actual;
        }

        return new DossierStatistics(
            new TranslatableMessage('elastic.total'),
            $concept,
            $scheduled,
            $public,
            $this->makeCountStatistics(new CountComparison($total, $excluded, $actual), $indexingQueueStatus),
        );
    }

    private function makeCountStatistics(
        CountComparison $countComparison,
        IndexingQueueStatus $indexingQueueStatus,
    ): CountStatistics {
        return new CountStatistics(
            $countComparison->total,
            $countComparison->excluded,
            $countComparison->getExpected(),
            $countComparison->actual,
            $countComparison->getMissing(),
            $countComparison->getPercentage(),
            $this->getSeverity($countComparison, $indexingQueueStatus),
        );
    }

    private function getSeverity(CountComparison $countComparison, IndexingQueueStatus $indexingQueueStatus): Severity
    {
        if ($countComparison->getMissing() === 0) {
            return Severity::SUCCESS;
        }

        if ($indexingQueueStatus->isIndexing) {
            return Severity::WARNING;
        }

        return Severity::DANGER;
    }
}
