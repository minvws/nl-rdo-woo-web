<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Publication\Dossier\Type\WooDecision\Inquiry;

use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentWithdrawReason;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inquiry\Inquiry;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inquiry\InquiryRepository;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Factory\InquiryFactory;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;

final class InquiryRepositoryTest extends SharedWebTestCase
{
    use AdminApplication;

    public function testGetDocumentsForBatchDownload(): void
    {
        $wooDecisionA = WooDecisionFactory::createOne();
        $wooDecisionB = WooDecisionFactory::createOne();

        // Not uploaded, so should not be included
        $docA = DocumentFactory::createOne([
            'dossiers' => [$wooDecisionA],
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne([
                'uploaded' => false,
            ]),
        ]);

        $docB = DocumentFactory::createOne([
            'dossiers' => [$wooDecisionA],
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne([
                'uploaded' => true,
            ]),
        ]);

        // Suspended, so should not be included
        $docC = DocumentFactory::createOne([
            'dossiers' => [$wooDecisionA],
            'judgement' => Judgement::PUBLIC,
            'suspended' => true,
            'fileInfo' => FileInfoFactory::createOne([
                'uploaded' => true,
            ]),
        ]);

        // Not public, so should not be included
        $docD = DocumentFactory::createOne([
            'dossiers' => [$wooDecisionA],
            'judgement' => Judgement::NOT_PUBLIC,
        ]);

        // Other dossier, so should not be included
        $docE = DocumentFactory::createOne([
            'dossiers' => [$wooDecisionB],
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne([
                'uploaded' => true,
            ]),
        ]);

        $inquiry = InquiryFactory::createOne([
            'dossiers' => [$wooDecisionA],
            'documents' => [$docA, $docB, $docC, $docD, $docE],
        ]);

        $result = self::fromContainer(InquiryRepository::class)
            ->getDocumentsForBatchDownload($inquiry, $wooDecisionA)
            ->getQuery()
            ->getResult();

        $this->assertEquals([$docB], $result);
    }

    public function testGetDocumentCountSummary(): void
    {
        $organisation = OrganisationFactory::new()->create();
        $wooDecision = WooDecisionFactory::new()->create([
            'organisation' => $organisation,
            'status' => $this->getFaker()->randomElement([DossierStatus::PREVIEW, DossierStatus::PUBLISHED]),
        ]);

        $documentsForWooDecision = DocumentFactory::createMany(2, ['dossiers' => [$wooDecision], 'judgement' => Judgement::NOT_PUBLIC]);

        $documentsForWooDecision[] = DocumentFactory::createOne([
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PUBLIC,
            'suspended' => true,
        ]);

        $documentsForWooDecision[] = DocumentFactory::createOne([
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PUBLIC,
            'suspended' => true,
        ]);

        $withDrawnDocument = DocumentFactory::createOne(['dossiers' => [$wooDecision], 'judgement' => Judgement::PUBLIC]);
        $withDrawnDocument->withdraw(DocumentWithdrawReason::DATA_IN_DOCUMENT, '');
        $documentsForWooDecision[] = $withDrawnDocument;

        $inquiry = InquiryFactory::createOne([
            'organisation' => $organisation,
            'dossiers' => [$wooDecision],
            'documents' => [
                ...$documentsForWooDecision,
            ],
        ]);

        $result = self::fromContainer(InquiryRepository::class)->getDocumentCountSummary($inquiry);

        self::assertEquals(3, $result->public);
        self::assertEquals(1, $result->publicWithdrawn);
        self::assertEquals(2, $result->publicSuspended);
        self::assertEquals(0, $result->partialPublic);
        self::assertEquals(0, $result->partialPublicWithdrawn);
        self::assertEquals(0, $result->partialPublicSuspended);
        self::assertEquals(0, $result->alreadyPublic);
        self::assertEquals(2, $result->notPublic);
    }

    public function testGetDocumentCountSummaryCountsPartialPublicWithWithdrawnAndSuspended(): void
    {
        $organisation = OrganisationFactory::new()->create();
        $wooDecision = WooDecisionFactory::new()->create([
            'organisation' => $organisation,
            'status' => $this->getFaker()->randomElement([DossierStatus::PREVIEW, DossierStatus::PUBLISHED]),
        ]);

        $plainPartialPublic = DocumentFactory::createMany(3, [
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PARTIAL_PUBLIC,
        ]);

        $suspendedPartialPublic = DocumentFactory::createOne([
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PARTIAL_PUBLIC,
            'suspended' => true,
        ]);

        $withdrawnPartialPublic = DocumentFactory::createOne([
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PARTIAL_PUBLIC,
        ]);
        $withdrawnPartialPublic->withdraw(DocumentWithdrawReason::DATA_IN_DOCUMENT, '');

        $inquiry = InquiryFactory::createOne([
            'organisation' => $organisation,
            'dossiers' => [$wooDecision],
            'documents' => [
                ...$plainPartialPublic,
                $suspendedPartialPublic,
                $withdrawnPartialPublic,
            ],
        ]);

        $result = self::fromContainer(InquiryRepository::class)->getDocumentCountSummary($inquiry);

        self::assertEquals(5, $result->partialPublic);
        self::assertEquals(1, $result->partialPublicWithdrawn);
        self::assertEquals(1, $result->partialPublicSuspended);
    }

    public function testGetDocumentCountSummaryExcludesDocumentsInConceptDossiers(): void
    {
        $organisation = OrganisationFactory::new()->create();
        $publishedWooDecision = WooDecisionFactory::new()->create([
            'organisation' => $organisation,
            'status' => DossierStatus::PUBLISHED,
        ]);
        $conceptWooDecision = WooDecisionFactory::new()->create([
            'organisation' => $organisation,
            'status' => DossierStatus::CONCEPT,
        ]);

        $publishedDoc = DocumentFactory::createOne([
            'dossiers' => [$publishedWooDecision],
            'judgement' => Judgement::PUBLIC,
        ]);

        $conceptDoc = DocumentFactory::createOne([
            'dossiers' => [$conceptWooDecision],
            'judgement' => Judgement::PUBLIC,
        ]);

        $inquiry = InquiryFactory::createOne([
            'organisation' => $organisation,
            'dossiers' => [$publishedWooDecision, $conceptWooDecision],
            'documents' => [$publishedDoc, $conceptDoc],
        ]);

        $result = self::fromContainer(InquiryRepository::class)->getDocumentCountSummary($inquiry);

        self::assertEquals(1, $result->public);
    }

    public function testGetDocumentCountSummaryOnlyCountsDocumentsAttachedToTheGivenInquiry(): void
    {
        $organisation = OrganisationFactory::new()->create();
        $wooDecision = WooDecisionFactory::new()->create([
            'organisation' => $organisation,
            'status' => DossierStatus::PUBLISHED,
        ]);

        $docForOurInquiry = DocumentFactory::createOne([
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PUBLIC,
        ]);

        $docForOtherInquiry = DocumentFactory::createOne([
            'dossiers' => [$wooDecision],
            'judgement' => Judgement::PUBLIC,
        ]);

        $ourInquiry = InquiryFactory::createOne([
            'organisation' => $organisation,
            'dossiers' => [$wooDecision],
            'documents' => [$docForOurInquiry],
        ]);

        InquiryFactory::createOne([
            'organisation' => $organisation,
            'dossiers' => [$wooDecision],
            'documents' => [$docForOtherInquiry],
        ]);

        $result = self::fromContainer(InquiryRepository::class)->getDocumentCountSummary($ourInquiry);

        self::assertEquals(1, $result->public);
    }

    public function testCountPubliclyAvailableDossiers(): void
    {
        $conceptWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::CONCEPT]);
        $previewWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PREVIEW]);
        $publishedWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PUBLISHED]);

        $inquiry = InquiryFactory::createOne([
            'dossiers' => [$conceptWooDecision, $publishedWooDecision, $previewWooDecision],
        ]);

        // Only $previewWooDecision and $publishedWooDecision should be counted
        $this->assertEquals(2, self::fromContainer(InquiryRepository::class)->countPubliclyAvailableDossiers($inquiry));
    }

    public function testGetDossiersForInquiryQueryBuilder(): void
    {
        $conceptWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::CONCEPT]);
        $previewWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PREVIEW]);
        $publishedWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PUBLISHED]);

        $docInPreviewAndInquiryA = DocumentFactory::createOne(['dossiers' => [$previewWooDecision]]);
        $docInPreviewAndInquiryB = DocumentFactory::createOne(['dossiers' => [$previewWooDecision]]);
        $docInPublishedAndInquiry = DocumentFactory::createOne(['dossiers' => [$publishedWooDecision]]);

        $inquiry = InquiryFactory::createOne([
            'dossiers' => [$conceptWooDecision, $publishedWooDecision, $previewWooDecision],
            'documents' => [$docInPreviewAndInquiryA, $docInPreviewAndInquiryB, $docInPublishedAndInquiry],
        ]);

        $result = self::fromContainer(InquiryRepository::class)
            ->getDossiersForInquiryQueryBuilder($inquiry)
            ->getQuery()
            ->getResult();

        $this->assertCount(2, $result);
        $this->assertContainsEquals(
            [
                0 => $publishedWooDecision,
                'docCount' => 1,
            ],
            $result,
        );
        $this->assertContainsEquals(
            [
                0 => $previewWooDecision,
                'docCount' => 2,
            ],
            $result,
        );
    }

    public function testGetQueryWithDocCountAndDossierCount(): void
    {
        $conceptWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::CONCEPT]);
        $previewWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PREVIEW]);
        $publishedWooDecision = WooDecisionFactory::createOne(['status' => DossierStatus::PUBLISHED]);
        $otherWooDecision = WooDecisionFactory::createOne();

        DocumentFactory::createOne(['dossiers' => [$conceptWooDecision]]);
        $docInPreviewAndInquiryA = DocumentFactory::createOne(['dossiers' => [$previewWooDecision]]);
        $docInPreviewAndInquiryB = DocumentFactory::createOne(['dossiers' => [$previewWooDecision]]);
        DocumentFactory::createOne(['dossiers' => [$previewWooDecision]]);
        $docInPublishedAndInquiry = DocumentFactory::createOne(['dossiers' => [$publishedWooDecision]]);
        DocumentFactory::createOne(['dossiers' => [$otherWooDecision]]);

        $inquiry = InquiryFactory::createOne([
            'dossiers' => [$conceptWooDecision, $publishedWooDecision, $previewWooDecision],
            'documents' => [$docInPreviewAndInquiryA, $docInPreviewAndInquiryB, $docInPublishedAndInquiry],
        ]);

        /** @var array<array-key, array{inquiry: Inquiry, documentCount: int, dossierCount: int}> $result */
        $result = self::fromContainer(InquiryRepository::class)
            ->getQueryWithDocCountAndDossierCount($inquiry->getOrganisation())
            ->getResult();

        $this->assertCount(1, $result);
        $this->assertEquals($result[0]['inquiry'], $inquiry);
        $this->assertEquals($result[0]['documentCount'], 3);
        $this->assertEquals($result[0]['dossierCount'], 3);
    }
}
