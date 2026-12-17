<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Publication\Dossier;

use Doctrine\ORM\NoResultException;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\DossierRepository;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Tests\Factory\DepartmentFactory;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\AnnualReport\AnnualReportFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\Covenant\CovenantFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\InvestigationReport\InvestigationReportFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\Publication\Subject\SubjectFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;

use function array_map;

final class DossierRepositoryTest extends SharedWebTestCase
{
    use AdminApplication;

    private DossierRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->repository = self::fromContainer(DossierRepository::class);
    }

    public function testRemove(): void
    {
        $dossier = CovenantFactory::createOne();

        $result = $this->repository->findOneByDossierId($dossier->getId());
        self::assertEquals($dossier->getId(), $result->getId());

        $this->repository->remove($result);

        $this->expectException(NoResultException::class);
        $this->repository->findOneByDossierId($dossier->getId());
    }

    public function testGetDossiersForOrganisationQueryBuilder(): void
    {
        $covenant = CovenantFactory::createOne();

        $result = $this->repository->getDossiersForOrganisationQueryBuilder(
            $covenant->getOrganisation(),
            [$covenant->getStatus()],
            [$covenant->getType()],
        )->getQuery()->getResult();

        self::assertCount(1, $result);
    }

    public function testFindDossiersPendingPublication(): void
    {
        $covenant = CovenantFactory::createOne(['status' => DossierStatus::SCHEDULED, 'completed' => true]);
        $wooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PREVIEW, 'completed' => true]);
        $annualReport = AnnualReportFactory::createOne(['status' => DossierStatus::CONCEPT, 'completed' => true]);
        $published = AnnualReportFactory::createOne(['status' => DossierStatus::PUBLISHED, 'completed' => false]);
        $uncompleted = AnnualReportFactory::createOne(['status' => DossierStatus::CONCEPT, 'completed' => false]);

        $result = $this->repository->findDossiersPendingPublication();
        $ids = array_map(
            static fn (AbstractDossier $dossier) => $dossier->getId()->toRfc4122(),
            $result,
        );

        self::assertContains($covenant->getId()->toRfc4122(), $ids);
        self::assertContains($wooDecision->getId()->toRfc4122(), $ids);
        self::assertContains($annualReport->getId()->toRfc4122(), $ids);
        self::assertNotContains($published->getId()->toRfc4122(), $ids);
        self::assertContains($uncompleted->getId()->toRfc4122(), $ids);
    }

    public function testGetRecentDossiersWithoutDepartmentFiltersUnpublishedAndLimitsResults(): void
    {
        $unpublished = AnnualReportFactory::createOne(['status' => DossierStatus::CONCEPT]);
        CovenantFactory::createOne(['status' => DossierStatus::PUBLISHED]);
        WooDecisionFactory::createOne(['status' => DossierStatus::PUBLISHED]);
        AnnualReportFactory::createOne(['status' => DossierStatus::PUBLISHED]);
        AnnualReportFactory::createOne(['status' => DossierStatus::PUBLISHED]);
        InvestigationReportFactory::createOne(['status' => DossierStatus::PUBLISHED]);

        $result = $this->repository->getRecentDossiers(4, null);
        $ids = array_map(
            static fn (AbstractDossier $dossier) => $dossier->getId()->toRfc4122(),
            $result,
        );

        self::assertCount(4, $result);
        self::assertNotContains($unpublished->getId()->toRfc4122(), $ids);
    }

    public function testGetRecentDossiersWithDepartmentFilter(): void
    {
        $department = DepartmentFactory::createOne();

        AnnualReportFactory::createOne(['status' => DossierStatus::CONCEPT, 'departments' => [$department]]);
        $publishedForDepartment = CovenantFactory::createOne(['status' => DossierStatus::PUBLISHED, 'departments' => [$department]]);
        CovenantFactory::createOne(['status' => DossierStatus::PUBLISHED, 'departments' => []]);

        $result = $this->repository->getRecentDossiers(4, $department);
        $ids = array_map(
            static fn (AbstractDossier $dossier) => $dossier->getId()->toRfc4122(),
            $result,
        );

        self::assertEquals([$publishedForDepartment->getId()->toRfc4122()], $ids);
    }

    public function testHasDossiersOnlyConsidersDossiersOfTheGivenOrganisation(): void
    {
        $organisationWithDossiers = OrganisationFactory::createOne();
        $organisationWithoutDossiers = OrganisationFactory::createOne();

        CovenantFactory::createOne(['organisation' => $organisationWithDossiers]);
        WooDecisionFactory::createOne(['organisation' => $organisationWithDossiers]);

        self::assertTrue($this->repository->hasDossiers($organisationWithDossiers));
        self::assertFalse($this->repository->hasDossiers($organisationWithoutDossiers));
    }

    public function testCountDossiersWithoutSubject(): void
    {
        WooDecisionFactory::createOne(['subject' => SubjectFactory::new()]);
        CovenantFactory::createOne(['subject' => null]);
        WooDecisionFactory::new()->concept()->create(['subject' => null]);

        self::assertSame(1, $this->repository->countDossiersWithoutSubject());
    }

    public function testGetDossiersWithoutSubject(): void
    {
        WooDecisionFactory::createOne(['subject' => SubjectFactory::new()]);
        $dossier = CovenantFactory::createOne(['subject' => null]);
        WooDecisionFactory::new()->concept()->create(['subject' => null]);

        $rows = $this->repository->getDossiersWithoutSubject(100);

        self::assertCount(1, $rows);
        self::assertSame($dossier->getId(), $rows[0]->getId());
    }
}
