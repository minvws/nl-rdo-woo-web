<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

use function round;

readonly class CountComparison
{
    public function __construct(
        public int $total,
        public int $excluded,
        public int $actual,
    ) {
    }

    public function getExpected(): int
    {
        return $this->total - $this->excluded;
    }

    public function getMissing(): int
    {
        return $this->getExpected() - $this->actual;
    }

    public function getPercentage(): float
    {
        $expected = $this->getExpected();

        if ($expected === 0 && $this->actual === 0) {
            return 100;
        }

        if ($expected === 0) {
            return 0;
        }

        return round(($this->actual / $expected) * 100, 2);
    }
}
