<?php

declare(strict_types=1);

namespace Shared\Service\Elastic;

use Elastic\Transport\NodePool\Node;
use Elastic\Transport\NodePool\Resurrect\ResurrectInterface;

readonly class AlwaysResurrect implements ResurrectInterface
{
    public function ping(Node $node): bool
    {
        return true;
    }
}
