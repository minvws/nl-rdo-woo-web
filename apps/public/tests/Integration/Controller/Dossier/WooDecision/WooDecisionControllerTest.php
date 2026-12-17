<?php

declare(strict_types=1);

namespace Public\Tests\Integration\Controller\Dossier\WooDecision;

use Public\Tests\Integration\PublicWebTestCase;
use Shared\Domain\Publication\Attachment\Enum\AttachmentWithdrawReason;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Decision\DecisionType;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Domain\Publication\FileInfo;
use Shared\Tests\Factory\DepartmentFactory;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Factory\History\HistoryFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionAttachmentFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionMainDocumentFactory;
use Shared\ValueObject\DocumentId;
use Shared\ValueObject\PlainDate;
use Shared\ValueObject\PublicationContext;

use function sprintf;
use function trim;

final class WooDecisionControllerTest extends PublicWebTestCase
{
    public function testDossierNumberChangeHistoryIsDisplayedOnPublicPage(): void
    {
        $client = static::createClient();

        $oldDossierNumber = self::getFaker()->uuid();
        $newDossierNumber = self::getFaker()->uuid();

        $department = DepartmentFactory::new();
        $dossier = WooDecisionFactory::createOne([
            'departments' => [$department],
            'dossierNumber' => $newDossierNumber,
            'status' => DossierStatus::PUBLISHED,
            'publicationDate' => self::getFaker()->plainDateBetween('-2 week', '-1 week'),
            'document' => WooDecisionMainDocumentFactory::new(),
        ]);

        HistoryFactory::createOne([
            'identifier' => $dossier->getId(),
            'context' => [
                'oldNr' => $oldDossierNumber,
                'newNr' => $newDossierNumber,
            ],
        ]);

        $client->request('GET', sprintf('/dossier/%s/%s', $dossier->getDocumentPrefix(), $newDossierNumber));

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString(
            sprintf('Referentienummer aangepast van %s naar %s', $oldDossierNumber, $newDossierNumber),
            (string) $client->getResponse()->getContent(),
        );
    }

    public function testDocumentsAreSortedByDocumentNumberByDefault(): void
    {
        $client = static::createClient();
        $dossier = WooDecisionFactory::new()->published()->create([
            'decision' => DecisionType::PUBLIC,
        ]);

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'judgement' => Judgement::PUBLIC,
            'publicationContext' => PublicationContext::fromString('pref-mat'),
            'documentId' => DocumentId::create('200'),
            'documentDate' => PlainDate::create('2024-02-01'),
            'fileInfo' => FileInfoFactory::new([
                'name' => 'alpha.pdf',
                'uploaded' => true,
            ]),
        ]);

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'judgement' => Judgement::PUBLIC,
            'publicationContext' => PublicationContext::fromString('pref-mat'),
            'documentId' => DocumentId::create('100'),
            'documentDate' => PlainDate::create('2024-01-01'),
            'fileInfo' => FileInfoFactory::new([
                'name' => 'zeta.pdf',
                'uploaded' => true,
            ]),
        ]);

        $client->request(
            'GET',
            sprintf('/dossier/%s/%s', $dossier->getDocumentPrefix(), $dossier->getDossierNumber()),
        );

        self::assertResponseIsSuccessful();

        $rows = $client->getCrawler()
            ->filter('[data-e2e-name="documents-section"] table.woo-table')
            ->first()
            ->filter('tbody tr');

        self::assertSame('pref-mat-100', trim($rows->eq(0)->filter('td')->eq(0)->text()));
    }

    public function testExplicitDocumentSortOverridesDefault(): void
    {
        $client = static::createClient();
        $dossier = WooDecisionFactory::new()->published()->create([
            'decision' => DecisionType::PUBLIC,
        ]);

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'judgement' => Judgement::PUBLIC,
            'publicationContext' => PublicationContext::fromString('pref-mat'),
            'documentId' => DocumentId::create('100'),
            'documentDate' => PlainDate::create('2024-02-01'),
            'fileInfo' => FileInfoFactory::new([
                'name' => 'zeta.pdf',
                'uploaded' => true,
            ]),
        ]);

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'judgement' => Judgement::PUBLIC,
            'publicationContext' => PublicationContext::fromString('pref-mat'),
            'documentId' => DocumentId::create('200'),
            'documentDate' => PlainDate::create('2024-01-01'),
            'fileInfo' => FileInfoFactory::new([
                'name' => 'alpha.pdf',
                'uploaded' => true,
            ]),
        ]);

        $client->request(
            'GET',
            sprintf(
                '/dossier/%s/%s?sort=doc.fileInfo.name&direction=asc',
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
            ),
        );

        self::assertResponseIsSuccessful();

        $rows = $client->getCrawler()
            ->filter('[data-e2e-name="documents-section"] table.woo-table')
            ->first()
            ->filter('tbody tr');

        self::assertSame('pref-mat-200', trim($rows->eq(0)->filter('td')->eq(0)->text()));
    }

    public function testUnuploadedAttachmentDetailPageShowsNotReadyNotice(): void
    {
        $client = static::createClient();
        $dossier = WooDecisionFactory::new()->published()->create([
            'decision' => DecisionType::PUBLIC,
            'decisionDate' => PlainDate::create('2024-01-01'),
            'document' => WooDecisionMainDocumentFactory::new(['formalDate' => PlainDate::create('2024-01-01')]),
        ]);
        $attachment = WooDecisionAttachmentFactory::createOne([
            'dossier' => $dossier,
            'fileInfo' => new FileInfo(),
        ]);
        $dossier->addAttachment($attachment);

        $client->request(
            'GET',
            sprintf('/dossier/%s/%s', $dossier->getDocumentPrefix(), $dossier->getDossierNumber()),
        );

        self::assertResponseIsSuccessful();
        $attachmentRows = $client->getCrawler()->filter('[data-e2e-name="dossier-attachments-row"]');
        self::assertCount(1, $attachmentRows);
        self::assertStringNotContainsString('0 bytes', $attachmentRows->first()->text());

        $client->request(
            'GET',
            sprintf(
                '/dossier/%s/%s/bijlage/%s',
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
                $attachment->getId()->toRfc4122(),
            ),
        );

        self::assertResponseIsSuccessful();
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Dit bestand zal spoedig aangeleverd worden', $content);
        self::assertCount(0, $client->getCrawler()->filter('[data-e2e-name="download-file-link"]'));
    }

    public function testWithdrawnAttachmentDoesNotShowNotReadyNotice(): void
    {
        $client = static::createClient();
        $dossier = WooDecisionFactory::new()->published()->create([
            'decision' => DecisionType::PUBLIC,
            'decisionDate' => PlainDate::create('2024-01-01'),
            'document' => WooDecisionMainDocumentFactory::new(['formalDate' => PlainDate::create('2024-01-01')]),
        ]);
        $attachment = WooDecisionAttachmentFactory::createOne([
            'dossier' => $dossier,
        ]);
        $attachment->withdraw(AttachmentWithdrawReason::UNRELATED, 'Niet relevant');

        $client->request(
            'GET',
            sprintf(
                '/dossier/%s/%s/bijlage/%s',
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
                $attachment->getId()->toRfc4122(),
            ),
        );

        self::assertResponseIsSuccessful();
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Deze bijlage is op dit moment niet beschikbaar', $content);
        self::assertStringNotContainsString('Dit bestand zal spoedig aangeleverd worden', $content);
        self::assertCount(0, $client->getCrawler()->filter('[data-e2e-name="download-file-link"]'));
    }
}
