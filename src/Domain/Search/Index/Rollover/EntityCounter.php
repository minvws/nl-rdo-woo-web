<?php

declare(strict_types=1);

namespace Shared\Domain\Search\Index\Rollover;

use Doctrine\ORM\EntityManagerInterface;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Erichard\ElasticQueryBuilder\Aggregation\NestedAggregation;
use Erichard\ElasticQueryBuilder\QueryBuilder;
use MinVWS\TypeArray\Exception\IncorrectDataTypeException;
use MinVWS\TypeArray\TypeArray;
use Shared\Domain\Publication\Attachment\Entity\AbstractAttachment;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\DossierTypeManager;
use Shared\Domain\Publication\Subject\SubjectRepository;
use Shared\Domain\Search\Index\ElasticDocumentType;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexDetails;
use Shared\Domain\Search\Index\Schema\ElasticField;
use Shared\Domain\Search\Index\Schema\ElasticNestedField;
use Shared\Service\Elastic\ElasticClientInterface;
use Shared\Service\Search\Query\Aggregation\AggregationName;
use Shared\Service\Search\Query\Dsl\Aggregation;
use Shared\Service\Search\Query\Dsl\Query;
use Webmozart\Assert\Assert;

use function count;
use function is_subclass_of;
use function sprintf;

readonly class EntityCounter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ElasticClientInterface $elasticClient,
        private DossierTypeManager $dossierTypeManager,
        private SubjectRepository $subjectRepository,
    ) {
    }

    /**
     * @throws IncorrectDataTypeException
     */
    public function getEntityCountComparisons(ElasticIndexDetails $elasticIndexDetails): EntityCountComparisons
    {
        $elasticCounts = $this->getElasticCounts($elasticIndexDetails);

        $databaseSubtypeCountsPerGroup = [];
        foreach (SubtypeGroup::cases() as $group) {
            $databaseSubtypeCountsPerGroup[$group->value] = [
                'count' => 0,
                'excluded' => 0,
                'pages' => 0,
                'excludedPages' => 0,
            ];
        }

        $dossierCountComparisons = [];
        foreach ($this->dossierTypeManager->getAllConfigs() as $typeConfig) {
            $entityClass = $typeConfig->getEntityClass();
            $type = ElasticDocumentType::fromEntityClass($entityClass);

            $dossierCountComparison = $this->getDossierCountComparison(
                $type,
                $entityClass,
                $elasticCounts['dossiers'][$type->value] ?? 0,
            );
            $dossierCountComparisons[] = $dossierCountComparison;

            if ($dossierCountComparison->countComparison->total === 0) {
                continue;
            }

            foreach ($typeConfig->getSubEntityClasses() as $subTypeClass) {
                $group = $this->getSubtypeGroup(ElasticDocumentType::fromEntityClass($subTypeClass));

                foreach ($this->getSubtypeDatabaseCounts($subTypeClass) as $key => $value) {
                    $databaseSubtypeCountsPerGroup[$group->value][$key] += $value;
                }
            }
        }

        $subtypeCountComparisons = [];
        foreach (SubtypeGroup::cases() as $group) {
            $databaseSubtypeCounts = $databaseSubtypeCountsPerGroup[$group->value];
            $elasticSubtypeCounts = $elasticCounts['subtypes'][$group->value];

            $subtypeCountComparisons[] = new SubtypeCountComparison(
                $group,
                new CountComparison(
                    $databaseSubtypeCounts['count'],
                    $databaseSubtypeCounts['excluded'],
                    $elasticSubtypeCounts['count'],
                ),
                new CountComparison(
                    $databaseSubtypeCounts['pages'],
                    $databaseSubtypeCounts['excludedPages'],
                    $elasticSubtypeCounts['pages'],
                ),
            );
        }

        return new EntityCountComparisons(
            $dossierCountComparisons,
            $subtypeCountComparisons,
            new CountComparison($this->subjectRepository->countWithLandingPage(), 0, $elasticCounts['subjects']),
        );
    }

    /**
     * @return array{
     *     dossiers: array<string, int>,
     *     subtypes: array<string, array{count: int, pages: int}>,
     *     subjects: int,
     * }
     *
     * @throws IncorrectDataTypeException
     */
    private function getElasticCounts(ElasticIndexDetails $elasticIndexDetails): array
    {
        $queryBuilder = new QueryBuilder();
        $queryBuilder->setIndex($elasticIndexDetails->name);
        $queryBuilder->setSize(0);

        $topLevelTypeAggregation = Aggregation::terms(
            name: ElasticField::TOPLEVEL_TYPE->value,
            fieldOrSource: ElasticField::TOPLEVEL_TYPE->value,
            aggregations: [
                Aggregation::filter(
                    name: AggregationName::MAIN_TYPES_ONLY,
                    query: Query::Terms(
                        field: ElasticField::TYPE->value,
                        values: ElasticDocumentType::getMainTypeValues(),
                    ),
                ),
                Aggregation::terms(
                    name: ElasticField::SUBLEVEL_TYPE->value,
                    fieldOrSource: ElasticField::SUBLEVEL_TYPE->value,
                    aggregations: [
                        new NestedAggregation(
                            ElasticNestedField::PAGES->value,
                            ElasticNestedField::PAGES->value,
                        ),
                    ],
                ),
            ],
        );
        $topLevelTypeAggregation->setSize(count(ElasticDocumentType::getMainTypes()) + count(ElasticDocumentType::getStandaloneTypes()));

        $queryBuilder->addAggregation($topLevelTypeAggregation);

        $response = $this->elasticClient->search($queryBuilder->build());
        Assert::isInstanceOf($response, Elasticsearch::class);

        $typedResponse = new TypeArray($response->asArray());

        $elasticCounts = [
            'dossiers' => [],
            'subtypes' => [],
            'subjects' => 0,
        ];

        foreach (SubtypeGroup::cases() as $group) {
            $elasticCounts['subtypes'][$group->value] = ['count' => 0, 'pages' => 0];
        }

        foreach ($typedResponse->getIterable('[aggregations][toplevel_type][buckets]') as $topLevelTypeBucket) {
            Assert::isInstanceOf($topLevelTypeBucket, TypeArray::class);

            $dossierTypeKey = $topLevelTypeBucket->getString('[key]');

            if ($dossierTypeKey === ElasticDocumentType::SUBJECT->value) {
                $elasticCounts['subjects'] = $topLevelTypeBucket->getInt('[doc_count]');

                continue;
            }

            $elasticCounts['dossiers'][$dossierTypeKey] = $topLevelTypeBucket->getInt('[main_types_only][doc_count]');

            foreach ($topLevelTypeBucket->getIterable('[sublevel_type][buckets]') as $subLevelTypeBucket) {
                Assert::isInstanceOf($subLevelTypeBucket, TypeArray::class);

                $group = $this->getSubtypeGroup(
                    ElasticDocumentType::from($subLevelTypeBucket->getString('[key]')),
                );

                $elasticCounts['subtypes'][$group->value]['count'] += $subLevelTypeBucket->getInt('[doc_count]');
                $elasticCounts['subtypes'][$group->value]['pages'] += $subLevelTypeBucket->getInt('[pages][doc_count]');
            }
        }

        return $elasticCounts;
    }

    /**
     * @param class-string $entityClass
     */
    private function getDossierCountComparison(
        ElasticDocumentType $type,
        string $entityClass,
        int $actual,
    ): DossierCountComparison {
        $repository = $this->entityManager->getRepository($entityClass);

        $total = $repository->count([]);
        if ($total === 0) {
            return new DossierCountComparison($type, 0, 0, 0, new CountComparison(0, 0, $actual));
        }

        return new DossierCountComparison(
            $type,
            $repository->count(['status' => DossierStatus::conceptCases()]),
            $repository->count(['status' => DossierStatus::SCHEDULED]),
            $repository->count(['status' => DossierStatus::publiclyAvailableCases()]),
            new CountComparison($total, 0, $actual),
        );
    }

    /**
     * @param class-string $class
     *
     * @return array{count: int, excluded: int, pages: int, excludedPages: int}
     */
    private function getSubtypeDatabaseCounts(string $class): array
    {
        $repository = $this->entityManager->getRepository($class);

        $pageCountCases = 'WHEN e.fileInfo.uploaded = false THEN 0 WHEN e.fileInfo.pageCount IS NULL THEN 1 ELSE e.fileInfo.pageCount';

        $queryBuilder = $repository->createQueryBuilder('e')
            ->select('COUNT(e.id) as count')
            ->addSelect(sprintf('COALESCE(SUM(CASE %s END), 0) as pages', $pageCountCases));

        if (! is_subclass_of($class, AbstractAttachment::class)) {
            /** @var array{count: int, pages: int} $result */
            $result = $queryBuilder->getQuery()->getSingleResult();

            return [
                'count' => $result['count'],
                'excluded' => 0,
                'pages' => $result['pages'],
                'excludedPages' => 0,
            ];
        }

        $queryBuilder
            ->addSelect('COALESCE(SUM(CASE WHEN e.withdrawn = true THEN 1 ELSE 0 END), 0) as excluded')
            ->addSelect(sprintf(
                'COALESCE(SUM(CASE WHEN e.withdrawn = false THEN 0 %s END), 0) as excludedPages',
                $pageCountCases,
            ));

        /** @var array{count: int, excluded: int, pages: int, excludedPages: int} */
        return $queryBuilder->getQuery()->getSingleResult();
    }

    private function getSubtypeGroup(ElasticDocumentType $elasticDocumentType): SubtypeGroup
    {
        if ($elasticDocumentType === ElasticDocumentType::ATTACHMENT) {
            return SubtypeGroup::ATTACHMENT;
        }

        if ($elasticDocumentType === ElasticDocumentType::WOO_DECISION_DOCUMENT) {
            return SubtypeGroup::DOCUMENT;
        }

        Assert::inArray($elasticDocumentType, ElasticDocumentType::getMainDocumentTypes());

        return SubtypeGroup::MAIN_DOCUMENT;
    }
}
