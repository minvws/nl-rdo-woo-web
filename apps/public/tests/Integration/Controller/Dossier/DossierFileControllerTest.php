<?php

declare(strict_types=1);

namespace Public\Tests\Integration\Controller\Dossier;

use Doctrine\ORM\EntityManagerInterface;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use Public\Tests\Integration\PublicWebTestCase;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\FileProvider\DossierFileType;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Domain\Publication\Dossier\Type\WooDecision\MainDocument\WooDecisionMainDocument;
use Shared\Domain\Publication\EntityWithFileInfo;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Factory\InventoryFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\Covenant\CovenantAttachmentFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\Covenant\CovenantFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Integration\VfsStreamHelpers;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;

use function sprintf;

final class DossierFileControllerTest extends PublicWebTestCase
{
    use VfsStreamHelpers;

    private vfsStreamDirectory $root;
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private string $documentPathPrefix;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = vfsStream::setup();
        $this->client = static::createClient();
        $this->entityManager = self::fromContainer(EntityManagerInterface::class);
        $this->documentPathPrefix = self::getContainer()->getParameter('document_path');
    }

    public function testDownloadingWooDecisionDocument(): void
    {
        $dossier = WooDecisionFactory::createOne();
        $document = DocumentFactory::createOne([
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::new([
                'uploaded' => true,
                'type' => 'pdf',
            ]),
        ]);

        $dossier->addDocument($document);

        $this->assertDownloadEndpoint(
            $dossier,
            $document,
            DossierFileType::DOCUMENT,
            expectedDownloadFileName: $document->getDocumentNumber()->toString() . '.pdf',
        );
    }

    public function testDownloadingWooDecisionDocumentUsesOriginalFileType(): void
    {
        $dossier = WooDecisionFactory::createOne();
        $document = DocumentFactory::createOne([
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::new([
                'uploaded' => true,
                'name' => 'foobar.docx',
                'mimetype' => 'application/pdf',
                'type' => 'pdf',
            ]),
        ]);

        $dossier->addDocument($document);

        $this->assertDownloadEndpoint(
            $dossier,
            $document,
            DossierFileType::DOCUMENT,
            expectedDownloadFileName: $document->getDocumentNumber()->toString() . '.pdf',
        );
    }

    public function testDownloadingDocumentViaThePublishedWooDecision(): void
    {
        $publishedWooDecision = WooDecisionFactory::new()
            ->published()
            ->create();
        $conceptWooDecision = WooDecisionFactory::new()
            ->concept()
            ->create();

        $document = DocumentFactory::createOne([
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::new([
                'uploaded' => true,
                'type' => 'pdf',
            ]),
            'dossiers' => [$publishedWooDecision, $conceptWooDecision],
        ]);

        $this->assertDownloadEndpoint(
            $publishedWooDecision,
            $document,
            DossierFileType::DOCUMENT,
            sprintf('%s.pdf', $document->getDocumentNumber()->toString()),
        );
    }

    public function testDownloadingDocumentViaTheConceptWooDecisionIsNotFound(): void
    {
        $publishedWooDecision = WooDecisionFactory::new()
            ->published()
            ->create();
        $conceptWooDecision = WooDecisionFactory::new()
            ->concept()
            ->create();

        $document = DocumentFactory::createOne([
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::new([
                'uploaded' => true,
                'type' => 'pdf',
            ]),
            'dossiers' => [$publishedWooDecision, $conceptWooDecision],
        ]);

        $this->client->request(
            'GET',
            sprintf(
                '/dossier/%s/%s/file/download/%s/%s',
                $conceptWooDecision->getDocumentPrefix(),
                $conceptWooDecision->getDossierNumber(),
                DossierFileType::DOCUMENT->value,
                $document->getId(),
            ),
        );

        self::assertResponseStatusCodeSame(404);
    }

    public function testDownloadingCovenantAttachment(): void
    {
        $dossier = CovenantFactory::createOne();
        $attachment = CovenantAttachmentFactory::createOne(['dossier' => $dossier]);

        $dossier->addAttachment($attachment);

        $this->assertDownloadEndpoint($dossier, $attachment, DossierFileType::ATTACHMENT);
    }

    public function testDownloadingWooDecisionMainDocument(): void
    {
        $dossier = WooDecisionFactory::new()->withMainDocument()->create();

        $mainDocument = $dossier->getMainDocument();
        self::assertInstanceOf(WooDecisionMainDocument::class, $mainDocument);

        $this->assertDownloadEndpoint($dossier, $mainDocument, DossierFileType::MAIN_DOCUMENT);
    }

    public function testDownloadingWooDecisionInventory(): void
    {
        $dossier = WooDecisionFactory::createOne();
        $inventory = InventoryFactory::createOne(['dossier' => $dossier]);

        $dossier->setInventory($inventory);

        $this->assertDownloadEndpoint(
            $dossier,
            $inventory,
            DossierFileType::INVENTORY,
            expectedDisposition: 'attachment',
        );
    }

    private function assertDownloadEndpoint(
        AbstractDossier $dossier,
        EntityWithFileInfo $entityWithFileInfo,
        DossierFileType $dossierFileType,
        ?string $expectedDownloadFileName = null,
        string $expectedDisposition = 'inline',
    ): void {
        $expectedDownloadFileName ??= $entityWithFileInfo->getFileInfo()->getName();

        $this->entityManager->flush();
        $this->entityManager->persist($dossier);

        $this->createFileForEntityOnVfs($entityWithFileInfo, $this->documentPathPrefix);

        $this->client->request(
            'GET',
            sprintf(
                '/dossier/%s/%s/file/download/%s/%s',
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
                $dossierFileType->value,
                $entityWithFileInfo->getId(),
            ),
        );

        if ($entityWithFileInfo instanceof Document) {
            self::assertResponseRedirects(
                sprintf('/document/%s/download', $entityWithFileInfo->getDocumentNumber()->toString()),
                Response::HTTP_MOVED_PERMANENTLY,
            );
            $this->client->followRedirect();
        }

        $this->assertResponseIsSuccessful();

        $this->assertResponseHeaderSame('Content-Type', $entityWithFileInfo->getFileInfo()->getMimetype() ?? '');
        $this->assertResponseHeaderSame('Content-Length', (string) $entityWithFileInfo->getFileInfo()->getSize());
        $this->assertResponseHeaderSame('Last-Modified', $entityWithFileInfo->getUpdatedAt()->format('D, d M Y H:i:s') . ' GMT');
        $this->assertResponseHeaderSame('Content-Disposition', sprintf('%s; filename="%s"', $expectedDisposition, $expectedDownloadFileName));
    }
}
