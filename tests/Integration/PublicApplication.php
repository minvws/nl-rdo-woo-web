<?php

declare(strict_types=1);

namespace Shared\Tests\Integration;

use Shared\ApplicationId;

trait PublicApplication
{
    protected static function getApplicationId(): ApplicationId
    {
        return ApplicationId::PUBLIC;
    }
}
