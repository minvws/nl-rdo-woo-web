<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

use Shared\Domain\Search\Index\Rollover\SubtypeGroup;

readonly class SubtypeStatistics
{
    public function __construct(
        public SubtypeGroup $subtypeGroup,
        public CountStatistics $objectCountStatistics,
        public CountStatistics $pageCountStatistics,
    ) {
    }
}
