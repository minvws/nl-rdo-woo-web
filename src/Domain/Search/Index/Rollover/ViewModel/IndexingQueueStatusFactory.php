<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover\ViewModel;

use Shared\Domain\Search\Index\Queue\IndexingQueue;
use Shared\Twig\Components\Admin\Severity;

readonly class IndexingQueueStatusFactory
{
    public function __construct(
        private IndexingQueue $indexingQueue,
    ) {
    }

    public function makeIndexingQueueStatus(): IndexingQueueStatus
    {
        $messageCount = $this->indexingQueue->getMessageCount();

        if ($messageCount === null) {
            return new IndexingQueueStatus(false, false, 0, Severity::NEUTRAL);
        }

        if ($messageCount === 0) {
            return new IndexingQueueStatus(true, false, 0, Severity::SUCCESS);
        }

        return new IndexingQueueStatus(true, true, $messageCount, Severity::WARNING);
    }
}
