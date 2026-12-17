<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Publication\Dossier\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Shared\Domain\Organisation\Organisation;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\Admin\DossierActionRequiredFilter;
use Shared\Domain\Publication\Dossier\Admin\DossierQueryConditions;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentWithdrawReason;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\Covenant\CovenantFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;

use function array_map;

final class DossierQueryConditionsTest extends SharedWebTestCase
{
    use AdminApplication;

    private EntityManagerInterface $entityManager;
    private DossierQueryConditions $queryConditions;
    private Organisation $organisation;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->entityManager = self::fromContainer(EntityManagerInterface::class);
        $this->queryConditions = new DossierQueryConditions();
        $this->organisation = OrganisationFactory::createOne();
    }

    public function testFilterOnIncompleteReturnsAllDossiersThatAreNotCompleted(): void
    {
        $incompleteWooDecision = WooDecisionFactory::createOne([
            'organisation' => $this->organisation,
            'status' => DossierStatus::PUBLISHED,
            'completed' => false,
        ]);
        $incompleteCovenant = CovenantFactory::createOne([
            'organisation' => $this->organisation,
            'completed' => false,
        ]);
        WooDecisionFactory::createOne([
            'organisation' => $this->organisation,
            'status' => DossierStatus::PUBLISHED,
            'completed' => true,
        ]);

        $this->assertDossierIds(
            [$incompleteWooDecision, $incompleteCovenant],
            $this->filterDossiers(DossierActionRequiredFilter::INCOMPLETE),
        );
    }

    public function testFilterOnUploadRequiredOnlyReturnsDossiersWithPublicMissingUploads(): void
    {
        $missingUpload = $this->createWooDecisionWithDocument(uploaded: false);
        $this->createWooDecisionWithDocument(uploaded: true);
        $this->createWooDecisionWithDocument(uploaded: false, judgement: Judgement::NOT_PUBLIC);
        $this->createWooDecisionWithDocument(uploaded: false, withdrawn: true);
        $this->createWooDecisionWithDocument(uploaded: false, suspended: true);

        $this->assertDossierIds(
            [$missingUpload],
            $this->filterDossiers(DossierActionRequiredFilter::UPLOAD_REQUIRED),
        );
    }

    public function testFilterOnWithdrawnOnlyReturnsDossiersWithAWithdrawnDocument(): void
    {
        $withdrawn = $this->createWooDecisionWithDocument(withdrawn: true);
        $this->createWooDecisionWithDocument();

        $this->assertDossierIds(
            [$withdrawn],
            $this->filterDossiers(DossierActionRequiredFilter::WITHDRAWN),
        );
    }

    public function testFilterOnSuspendedOnlyReturnsDossiersWithASuspendedDocument(): void
    {
        $suspended = $this->createWooDecisionWithDocument(suspended: true);
        $this->createWooDecisionWithDocument();

        $this->assertDossierIds(
            [$suspended],
            $this->filterDossiers(DossierActionRequiredFilter::SUSPENDED),
        );
    }

    public function testFilterOnMultipleActionRequiredValuesUsesOrSemantics(): void
    {
        $withdrawn = $this->createWooDecisionWithDocument(withdrawn: true);
        $suspended = $this->createWooDecisionWithDocument(suspended: true);
        $this->createWooDecisionWithDocument();

        $this->assertDossierIds(
            [$withdrawn, $suspended],
            $this->filterDossiers(
                DossierActionRequiredFilter::WITHDRAWN,
                DossierActionRequiredFilter::SUSPENDED,
            ),
        );
    }

    public function testFilterOnDossierAndDocumentActionRequiredValuesReturnsUnion(): void
    {
        $incomplete = CovenantFactory::createOne([
            'organisation' => $this->organisation,
            'completed' => false,
        ]);
        CovenantFactory::createOne([
            'organisation' => $this->organisation,
            'completed' => true,
        ]);
        $missingUpload = $this->createWooDecisionWithDocument(uploaded: false, completed: true);
        $withdrawn = $this->createWooDecisionWithDocument(withdrawn: true, completed: true);
        $this->createWooDecisionWithDocument(uploaded: false, judgement: Judgement::NOT_PUBLIC, completed: true);
        $this->createWooDecisionWithDocument(suspended: true, completed: true);

        $this->assertDossierIds(
            [$incomplete, $missingUpload, $withdrawn],
            $this->filterDossiers(
                DossierActionRequiredFilter::INCOMPLETE,
                DossierActionRequiredFilter::UPLOAD_REQUIRED,
                DossierActionRequiredFilter::WITHDRAWN,
            ),
        );
    }

    private function createWooDecisionWithDocument(
        bool $uploaded = true,
        Judgement $judgement = Judgement::PUBLIC,
        bool $withdrawn = false,
        bool $suspended = false,
        bool $completed = false,
    ): WooDecision {
        $dossier = WooDecisionFactory::createOne([
            'organisation' => $this->organisation,
            'status' => DossierStatus::PUBLISHED,
            'completed' => $completed,
        ]);

        $document = DocumentFactory::createOne([
            'fileInfo' => FileInfoFactory::new(['uploaded' => $uploaded]),
            'judgement' => $judgement,
        ]);

        if ($withdrawn) {
            $document->withdraw(DocumentWithdrawReason::DATA_IN_DOCUMENT, 'Test');
        }

        if ($suspended) {
            $document->setSuspended(true);
        }

        $dossier->addDocument($document);
        $this->entityManager->flush();

        return $dossier;
    }

    /**
     * @return list<AbstractDossier>
     */
    private function filterDossiers(DossierActionRequiredFilter ...$filters): array
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('dos')
            ->from(AbstractDossier::class, 'dos')
            ->where('dos.organisation = :organisation')
            ->setParameter('organisation', $this->organisation);

        $this->queryConditions->filterOnActionRequired($queryBuilder, ...$filters);

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * @param list<AbstractDossier> $expected
     * @param list<AbstractDossier> $actual
     */
    private function assertDossierIds(array $expected, array $actual): void
    {
        self::assertEqualsCanonicalizing(
            array_map(static fn (AbstractDossier $dossier): string => $dossier->getId()->toRfc4122(), $expected),
            array_map(static fn (AbstractDossier $dossier): string => $dossier->getId()->toRfc4122(), $actual),
        );
    }
}
