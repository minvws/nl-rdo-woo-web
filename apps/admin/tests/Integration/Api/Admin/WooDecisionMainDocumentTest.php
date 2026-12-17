<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Api\Admin;

use Admin\Api\Admin\WooDecisionMainDocument\WooDecisionMainDocumentDto;
use Carbon\CarbonImmutable;
use League\Flysystem\FilesystemOperator;
use Mockery;
use Mockery\MockInterface;
use Shared\Domain\Publication\Attachment\Enum\AttachmentLanguage;
use Shared\Domain\Publication\Attachment\Enum\AttachmentType;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Upload\Handler\UploadHandlerInterface;
use Shared\Domain\Upload\UploadEntity;
use Shared\Service\Storage\EntityStorageService;
use Shared\Service\Uploader\UploadGroupId;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionMainDocumentFactory;
use Shared\Tests\Factory\UploadEntityFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function sprintf;
use function Zenstruck\Foundry\Persistence\save;

final class WooDecisionMainDocumentTest extends AdminApiTestCase
{
    protected static ?bool $alwaysBootKernel = false;

    private UploadHandlerInterface&MockInterface $uploadHandler;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->uploadHandler = Mockery::mock(UploadHandlerInterface::class);
        self::getContainer()->set(UploadHandlerInterface::class, $this->uploadHandler);
    }

    public function testGetWooDecisionMainDocumentReturnsEmptySetUntilCreated(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $dossier = WooDecisionFactory::createOne([
            'organisation' => $user->getOrganisation(),
            'status' => DossierStatus::CONCEPT,
        ]);

        $response = self::createAdminApiClient($user)
            ->request(
                Request::METHOD_GET,
                sprintf('/balie/api/dossiers/%s/woo-decision-main-document', $dossier->getId()),
            );
        $this->assertCount(0, $response->toArray(), 'Expected no main documents yet');

        $upload = UploadEntityFactory::createOne([
            'uploadGroupId' => UploadGroupId::MAIN_DOCUMENTS,
            'context' => new InputBag([
                'dossierId' => $dossier->getId()->toRfc4122(),
            ]),
        ]);

        $upload->finishUploading(
            filename: 'filename.pdf',
            size: 3547981,
        );
        save($upload);

        $upload->passValidation(mimeType: 'application/pdf');
        save($upload);

        $this->uploadHandler
            ->expects('moveUploadedFileToStorage')
            ->with(
                Mockery::on(static fn (UploadEntity $uploadEntity) => $uploadEntity->getId()->equals($upload->getId())),
                Mockery::type(FilesystemOperator::class),
                Mockery::type('string'),
            )
            ->andReturnUsing(function (UploadEntity $uploadEntity, FilesystemOperator $filesystem, string $filePath): void {
                $filesystem->write($filePath, $this->getFaker()->text());
            });

        $data = [
            'formalDate' => CarbonImmutable::yesterday()->format('Y-m-d'),
            'internalReference' => 'foo bar',
            'type' => AttachmentType::JUDGEMENT_ON_WOB_WOO_REQUEST->value,
            'language' => AttachmentLanguage::NLD->value,
            'grounds' => ['bar', 'foo'],
            'uploadUuid' => $upload->getUploadId(),
        ];
        self::createAdminApiClient($user)
            ->request(
                Request::METHOD_POST,
                sprintf('/balie/api/dossiers/%s/woo-decision-main-document', $dossier->getId()),
                ['json' => $data],
            );

        self::assertResponseStatusCodeSame(201);

        $response = self::createAdminApiClient($user)
            ->request(
                Request::METHOD_GET,
                sprintf('/balie/api/dossiers/%s/woo-decision-main-document', $dossier->getId()),
            );
        self::assertResponseIsSuccessful();
        $this->assertCount(1, $response->toArray(), 'Expected one main document');

        unset($data['uploadUuid']); // This is only used for processing and not returned in the response
        self::assertJsonContains([$data]);
    }

    public function testUpdateWooDecisionDocument(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $document = WooDecisionMainDocumentFactory::createOne([
            'fileInfo' => FileInfoFactory::createOne([
                'name' => 'test_file.pdf',
            ]),
            'dossier' => WooDecisionFactory::createOne([
                'organisation' => $user->getOrganisation(),
            ]),
        ]);

        $updateResponse = self::createAdminApiClient($user)
            ->request(
                Request::METHOD_PUT,
                sprintf(
                    '/balie/api/dossiers/%s/woo-decision-main-document/%s',
                    $document->getDossier()->getId(),
                    $document->getId(),
                ),
                [
                    'json' => [
                        'name' => 'foobar.pdf',
                    ],
                ],
            );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertMatchesResourceItemJsonSchema(WooDecisionMainDocumentDto::class);

        $getResponse = self::createAdminApiClient($user)
            ->request(
                Request::METHOD_GET,
                sprintf(
                    '/balie/api/dossiers/%s/woo-decision-main-document/%s',
                    $document->getDossier()->getId(),
                    $document->getId(),
                ),
            );

        self::assertResponseIsSuccessful();
        self::assertMatchesResourceItemJsonSchema(WooDecisionMainDocumentDto::class);

        $this->assertSame($updateResponse->toArray(), $getResponse->toArray());
    }

    public function testReplacingMainDocumentWithDifferentFilenameRemovesOldFile(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();
        $dossier = WooDecisionFactory::createOne([
            'organisation' => $user->getOrganisation(),
            'status' => DossierStatus::PREVIEW,
        ]);
        $document = WooDecisionMainDocumentFactory::createOne(['dossier' => $dossier]);
        $storage = self::getContainer()->get('document.storage');
        $entityStorage = self::getContainer()->get(EntityStorageService::class);
        $oldPath = $entityStorage->generateEntityPath($document, 'besluitbrief.txt');
        $newPath = $entityStorage->generateEntityPath($document, 'dummy.txt');
        $document->getFileInfo()->setPath($oldPath)->setUploaded(true);
        save($document);

        $upload = UploadEntityFactory::createOne([
            'uploadGroupId' => UploadGroupId::MAIN_DOCUMENTS,
            'context' => new InputBag(['dossierId' => $dossier->getId()->toRfc4122()]),
        ]);
        $upload->finishUploading(filename: 'dummy.txt', size: 3);
        $upload->passValidation(mimeType: 'text/plain');
        save($upload);

        $this->uploadHandler->expects('moveUploadedFileToStorage')
            ->with(
                Mockery::on(static fn (UploadEntity $entity) => $entity->getId()->equals($upload->getId())),
                Mockery::type(FilesystemOperator::class),
                $newPath,
            )
            ->andReturnUsing(static function (UploadEntity $entity, FilesystemOperator $filesystem, string $path): void {
                $filesystem->write($path, 'new');
            });

        $storage->write($oldPath, 'old');

        self::createAdminApiClient($user)->request(
            Request::METHOD_PUT,
            sprintf('/balie/api/dossiers/%s/woo-decision-main-document/%s', $dossier->getId(), $document->getId()),
            ['json' => ['uploadUuid' => $upload->getUploadId()]],
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertTrue($storage->fileExists($newPath), 'The replacement file should exist in document storage.');
        self::assertFalse($storage->fileExists($oldPath), 'The original file should be removed from document storage.');
    }

    public function testWooDecisionMainDocumentCanBeDeletedAfterCreation(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $dossier = WooDecisionFactory::createOne([
            'organisation' => $user->getOrganisation(),
            'status' => DossierStatus::CONCEPT,
        ]);

        $wooDecisionMainDocument = WooDecisionMainDocumentFactory::createOne(['dossier' => $dossier]);

        self::createAdminApiClient($user)
            ->request(
                Request::METHOD_DELETE,
                sprintf(
                    '/balie/api/dossiers/%s/woo-decision-main-document/%s',
                    $dossier->getId(),
                    $wooDecisionMainDocument->getId(),
                ),
            );
        self::assertResponseStatusCodeSame(204);
    }

    public function testWooDecisionMainDocumentCannotBeDeletedForAPublishedDossier(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $dossier = WooDecisionFactory::createOne([
            'organisation' => $user->getOrganisation(),
            'status' => DossierStatus::PUBLISHED,
        ]);

        WooDecisionMainDocumentFactory::createOne(['dossier' => $dossier]);

        self::createAdminApiClient($user)
            ->request(
                Request::METHOD_DELETE,
                sprintf(
                    '/balie/api/dossiers/%s/woo-decision-main-document',
                    $dossier->getId(),
                ),
            );
        self::assertResponseStatusCodeSame(405);
    }

    public function testWooDecisionMainDocumentCannotBeDeletedForADossierFromAnotherOrganisation(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $anotherOrganisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne([
            'organisation' => $anotherOrganisation,
            'status' => DossierStatus::CONCEPT,
        ]);

        $wooDecisionMainDocument = WooDecisionMainDocumentFactory::createOne(['dossier' => $dossier]);

        self::createAdminApiClient($user)
            ->request(
                Request::METHOD_DELETE,
                sprintf(
                    '/balie/api/dossiers/%s/woo-decision-main-document/%s',
                    $dossier->getId(),
                    $wooDecisionMainDocument->getId(),
                ),
            );
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testUpdateWooDecisionDocumentNotPossibleForADossierFromAnotherOrganisation(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $anotherOrganisation = OrganisationFactory::createOne();

        $document = WooDecisionMainDocumentFactory::createOne([
            'fileInfo' => FileInfoFactory::createOne([
                'name' => 'test_file.pdf',
            ]),
            'dossier' => WooDecisionFactory::createOne([
                'organisation' => $anotherOrganisation,
            ]),
        ]);

        self::createAdminApiClient($user)
            ->request(
                Request::METHOD_PUT,
                sprintf(
                    '/balie/api/dossiers/%s/woo-decision-main-document/%s',
                    $document->getDossier()->getId(),
                    $document->getId(),
                ),
                [
                    'json' => [
                        'name' => 'foobar.pdf',
                    ],
                ],
            );

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testGetWooDecisionMainDocumentNotPossibleForADossierFromAnotherOrganisation(): void
    {
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        $anotherOrganisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $anotherOrganisation]);

        self::createAdminApiClient($user)
            ->request(
                Request::METHOD_GET,
                sprintf('/balie/api/dossiers/%s/woo-decision-main-document', $dossier->getId()),
            );

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
