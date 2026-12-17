<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Elastic;

use Elastic\Transport\NodePool\Node;
use Shared\Service\Elastic\AlwaysResurrect;
use Shared\Tests\Unit\UnitTestCase;

class AlwaysResurrectTest extends UnitTestCase
{
    public function testPingAlwaysReturnsTrue(): void
    {
        $node = new Node($this->getFaker()->url());

        $alwaysResurrect = new AlwaysResurrect();

        self::assertTrue($alwaysResurrect->ping($node));
    }
}
