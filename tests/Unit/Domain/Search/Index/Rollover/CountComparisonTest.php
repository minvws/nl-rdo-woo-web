<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Search\Index\Rollover;

use Shared\Domain\Search\Index\Rollover\CountComparison;
use Shared\Tests\Unit\UnitTestCase;

class CountComparisonTest extends UnitTestCase
{
    public function testValues(): void
    {
        $countComparison = new CountComparison(10, 2, 3);

        self::assertSame(10, $countComparison->total);
        self::assertSame(2, $countComparison->excluded);
        self::assertSame(3, $countComparison->actual);
        self::assertSame(8, $countComparison->getExpected());
        self::assertSame(5, $countComparison->getMissing());
        self::assertSame(37.5, $countComparison->getPercentage());
    }

    public function testPercentageWhenActualIsZero(): void
    {
        $excluded = $this->getFaker()->numberBetween(1, 100);

        $countComparison = new CountComparison($excluded, $excluded, 0);

        self::assertSame(100.0, $countComparison->getPercentage());
    }

    public function testGetPercentageWhenTotalIsZero(): void
    {
        $countComparison = new CountComparison(0, 0, $this->getFaker()->numberBetween(1, 100));

        self::assertSame(0.0, $countComparison->getPercentage());
    }
}
