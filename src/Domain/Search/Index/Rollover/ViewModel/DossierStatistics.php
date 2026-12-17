<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

use Symfony\Contracts\Translation\TranslatableInterface;

readonly class DossierStatistics
{
    public function __construct(
        public TranslatableInterface $label,
        public int $concept,
        public int $scheduled,
        public int $public,
        public CountStatistics $countStatistics,
    ) {
    }
}
