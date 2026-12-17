<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

use Shared\Domain\Search\Index\ElasticDocumentType;

readonly class DossierCountComparison
{
    public function __construct(
        public ElasticDocumentType $type,
        public int $concept,
        public int $scheduled,
        public int $public,
        public CountComparison $countComparison,
    ) {
    }
}
