<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

readonly class SubtypeCountComparison
{
    public function __construct(
        public SubtypeGroup $subtypeGroup,
        public CountComparison $objectCountComparison,
        public CountComparison $pageCountComparison,
    ) {
    }
}
