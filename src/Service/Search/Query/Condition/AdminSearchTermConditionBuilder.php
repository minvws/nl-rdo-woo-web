<?php

declare(strict_types=1);

namespace Shared\Service\Search\Query\Condition;

use Erichard\ElasticQueryBuilder\Query\BoolQuery;
use Erichard\ElasticQueryBuilder\Query\NestedQuery;
use Erichard\ElasticQueryBuilder\Query\WildcardQuery;
use Override;
use Shared\Domain\Search\Index\Schema\ElasticField;
use Shared\Domain\Search\Index\Schema\ElasticNestedField;
use Shared\Domain\Search\Index\Schema\ElasticPath;
use Shared\Domain\Search\Query\SearchParameters;
use Shared\Service\Search\Query\Dsl\CaseInsensitiveWildcardQuery;
use Shared\Service\Search\Query\Dsl\Query;
use Shared\Service\Search\Query\Dsl\QueryParameter;

use function sprintf;

class AdminSearchTermConditionBuilder extends SearchTermConditionBuilder
{
    /**
     * @return list<BoolQuery>
     */
    #[Override]
    protected function createTypeQueries(SearchParameters $searchParameters): array
    {
        return [
            $this->createDocumentQuery($searchParameters),
            $this->createMainTypesQuery($searchParameters),
        ];
    }

    #[Override]
    public function createDocumentQuery(SearchParameters $searchParameters): BoolQuery
    {
        return Query::bool(
            should: [
                $this->getNestedDossiersTitleAndSummaryQuery($searchParameters),
                $this->getDocumentFilenameQuery($searchParameters),
                $this->getDocumentNumberQuery($searchParameters),
                $this->getDocumentIdQuery($searchParameters),
                $this->getInquiryNumberQuery($searchParameters),
                $this->getContainsQuery(
                    sprintf('%s.keyword', ElasticField::FILENAME->value),
                    $searchParameters,
                ),
                $this->getContainsQuery(ElasticField::DOCUMENT_NUMBER->value, $searchParameters),
            ],
            filter: [
                $this->getTypeFilter(),
            ],
        )->setParams([QueryParameter::MINIMUM_SHOULD_MATCH => 1]);
    }

    #[Override]
    public function createMainTypesQuery(SearchParameters $searchParameters): BoolQuery
    {
        $query = parent::createMainTypesQuery($searchParameters);
        $query->addShould(
            Query::simpleQueryString(
                fields: [ElasticField::INQUIRY_NUMBERS->value],
                query: $searchParameters->query,
            ),
        );
        $query->addShould($this->getContainsQuery(ElasticField::DOSSIER_NUMBER->value, $searchParameters));
        $query->addShould($this->getContainsQuery(ElasticField::INQUIRY_NUMBERS->value, $searchParameters));

        return $query;
    }

    private function getInquiryNumberQuery(SearchParameters $searchParameters): NestedQuery
    {
        return Query::nested(
            path: ElasticNestedField::DOSSIERS->value,
            query: Query::simpleQueryString(
                fields: [
                    ElasticPath::dossiersInquiryNumbers()->value,
                ],
                query: $searchParameters->query,
            ),
        );
    }

    private function getContainsQuery(string $field, SearchParameters $searchParameters): CaseInsensitiveWildcardQuery
    {
        return new CaseInsensitiveWildcardQuery(
            field: $field,
            value: sprintf('*%s*', WildcardQuery::escapeWildcards($searchParameters->query)),
        );
    }
}
