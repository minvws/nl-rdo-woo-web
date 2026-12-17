<?php

declare(strict_types=1);

namespace Shared\Twig\Components\Admin;

enum Severity
{
    case SUCCESS;
    case WARNING;
    case DANGER;
    case NEUTRAL;

    public function getBadgeCssClass(): string
    {
        return match ($this) {
            self::SUCCESS => 'bhr-badge--green',
            self::WARNING => 'bhr-badge--yellow',
            self::DANGER => 'bhr-badge--red',
            self::NEUTRAL => 'bhr-badge--grey',
        };
    }
}
