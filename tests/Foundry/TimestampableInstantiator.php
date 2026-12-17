<?php

declare(strict_types=1);

namespace Shared\Tests\Foundry;

use Zenstruck\Foundry\Object\Instantiator;

final class TimestampableInstantiator
{
    public static function withCreatedAt(): Instantiator
    {
        return Instantiator::withConstructor()->alwaysForce('createdAt');
    }
}
