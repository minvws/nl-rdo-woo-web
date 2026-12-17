<?php

declare(strict_types=1);

namespace Shared\Tests\Integration;

use Shared\ApplicationId;

trait WorkerApplication
{
    protected static function getApplicationId(): ApplicationId
    {
        return ApplicationId::WORKER;
    }
}
