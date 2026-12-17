<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

use Shared\Twig\Components\Admin\Severity;

readonly class IndexingQueueStatus
{
    public function __construct(
        public bool $isAvailable,
        public bool $isIndexing,
        public int $messageCount,
        public Severity $severity,
    ) {
    }
}
