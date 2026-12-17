<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

use Shared\Twig\Components\Admin\Severity;

readonly class CountStatistics
{
    public function __construct(
        public int $total,
        public int $excluded,
        public int $expected,
        public int $actual,
        public int $missing,
        public float $percentage,
        public Severity $severity,
    ) {
    }
}
