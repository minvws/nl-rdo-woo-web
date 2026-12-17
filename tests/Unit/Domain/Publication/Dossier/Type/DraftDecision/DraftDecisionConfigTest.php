<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Domain\Publication\Dossier\Type\DraftDecision;

use Mockery;
use Shared\Domain\Publication\Dossier\Type\DraftDecision\DraftDecisionConfig;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Workflow\WorkflowInterface;

final class DraftDecisionConfigTest extends UnitTestCase
{
    public function testSecurityExpressionIsNull(): void
    {
        $config = new DraftDecisionConfig(Mockery::mock(WorkflowInterface::class));

        self::assertNull($config->getSecurityExpression());
    }
}
