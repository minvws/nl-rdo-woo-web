<?php

declare(strict_types=1);

namespace Shared\Service\Search\Query\Dsl;

use Erichard\ElasticQueryBuilder\Contracts\QueryInterface;
use Override;

final readonly class CaseInsensitiveWildcardQuery implements QueryInterface
{
    public function __construct(
        private string $field,
        private string $value,
    ) {
    }

    /**
     * @return array{wildcard: array<string, array{value: string, case_insensitive: true}>}
     */
    #[Override]
    public function build(): array
    {
        return [
            'wildcard' => [
                $this->field => [
                    'value' => $this->value,
                    'case_insensitive' => true,
                ],
            ],
        ];
    }
}
