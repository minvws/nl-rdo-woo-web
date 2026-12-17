<?php

declare(strict_types=1);

namespace Shared\Tests\Integration\Domain\Publication\Dossier\Type\WooDecision\Document;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentRepository;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentWithdrawReason;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\FileInfoFactory;
use Shared\Tests\Factory\InquiryFactory;
use Shared\Tests\Factory\OrganisationFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Integration\AdminApplication;
use Shared\Tests\Integration\SharedWebTestCase;
use Shared\Tests\Story\WooIndexWooDecisionStory;
use Shared\ValueObject\DocumentId;
use Shared\ValueObject\DocumentNumber;
use Shared\ValueObject\ExternalId;
use Shared\ValueObject\PlainDate;
use Shared\ValueObject\PublicationContext;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Attribute\WithStory;

use function array_map;
use function iterator_to_array;
use function str_repeat;
use function strtoupper;
use function Zenstruck\Foundry\Persistence\save;

final class DocumentRepositoryTest extends SharedWebTestCase
{
    use AdminApplication;

    private DocumentRepository $documentRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->documentRepository = self::fromContainer(DocumentRepository::class);
    }

    public function testSaveAndRemove(): void
    {
        $document = new Document();
        $document->setPublicationContext(PublicationContext::fromString('abc'));
        $document->setDocumentId(DocumentId::create('123'));

        $this->documentRepository->save($document, true);
        $result = $this->documentRepository->find($document->getId());
        self::assertEquals($document, $result);

        $this->documentRepository->remove($document, true);
        self::assertNull(
            $this->documentRepository->find($document->getId()),
        );
    }

    #[DataProvider('generatedDocumentNumberProvider')]
    public function testGeneratedDocumentNumberMatchesTheOneComposedInPhp(string $publicationContext, string $documentId): void
    {
        $document = new Document();
        $document->setPublicationContext(PublicationContext::fromString($publicationContext));
        $document->setDocumentId(DocumentId::create($documentId));
        $this->documentRepository->save($document, true);

        $storedDocumentNumber = self::fromContainer(EntityManagerInterface::class)
            ->getConnection()
            ->fetchOne('SELECT document_number FROM document WHERE id = :id', ['id' => $document->getId()->toRfc4122()]);

        self::assertSame($document->getDocumentNumber()->toString(), $storedDocumentNumber);
        self::assertSame($document, $this->documentRepository->findByDocumentNumber($document->getDocumentNumber()));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function generatedDocumentNumberProvider(): array
    {
        return [
            'plain' => ['abc', '123'],
            'uppercase document id' => ['abc', 'ABC-123.Def'],
            'all allowed characters' => ['a.b_c~d-e', 'x.Y-z.9'],
            'maximum lengths' => [str_repeat('a', 255), str_repeat('B', 170)],
        ];
    }

    public function testFindByDocumentNumbers(): void
    {
        $dossier = WooDecisionFactory::createOne();
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
        ]);

        $documents = $this->documentRepository->findByDocumentNumbers([
            DocumentNumber::fromString('foo-123'),
        ]);

        self::assertCount(1, $documents);
        self::assertSame($document->getId(), $documents[0]->getId());
        self::assertSame('foo-123', $documents[0]->getDocumentNumber()->toString());
    }

    public function testFindByFamilyId(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossierA = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierB = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierC = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::CONCEPT]);

        $documentNumberA = 'foo-123';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossierA],
            'familyId' => 123,
        ]);
        $documentNumberB = 'foo-456';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossierA],
            'familyId' => 456,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('789'),
            'dossiers' => [$dossierB],
            'familyId' => 123,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('999'),
            'dossiers' => [$dossierC],
            'familyId' => 123,
        ]);

        $result = $this->documentRepository->findByFamilyId(
            $dossierA,
            123,
        );
        self::assertCount(1, $result);
        self::assertSame($documentNumberA, $result[0]->getdocumentNumber()->toString());

        $result = $this->documentRepository->findByFamilyId(
            $dossierA,
            456,
        );
        self::assertCount(1, $result);
        self::assertSame($documentNumberB, $result[0]->getdocumentNumber()->toString());

        $result = $this->documentRepository->findByFamilyId(
            $dossierC,
            123,
        );
        self::assertCount(0, $result);
    }

    public function testFindByThreadId(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossierA = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierB = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierC = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::CONCEPT]);

        $documentNumberA = 'foo-123';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossierA],
            'threadId' => 123,
        ]);
        $documentNumberB = 'foo-456';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossierA],
            'threadId' => 456,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('789'),
            'dossiers' => [$dossierB],
            'threadId' => 123,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('999'),
            'dossiers' => [$dossierC],
            'threadId' => 123,
        ]);

        $result = $this->documentRepository->findByThreadId(
            $dossierA,
            123,
        );
        self::assertCount(1, $result);
        self::assertSame($documentNumberA, $result[0]->getdocumentNumber()->toString());

        $result = $this->documentRepository->findByThreadId(
            $dossierA,
            456,
        );
        self::assertCount(1, $result);
        self::assertSame($documentNumberB, $result[0]->getdocumentNumber()->toString());

        $result = $this->documentRepository->findByThreadId(
            $dossierC,
            123,
        );
        self::assertCount(0, $result);
    }

    public function testPagecount(): void
    {
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'fileInfo' => FileInfoFactory::createOne([
                'pageCount' => 100,
            ]),
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'fileInfo' => FileInfoFactory::createOne([
                'pageCount' => 100,
            ]),
        ]);

        self::assertEquals(200, $this->documentRepository->pagecount());
    }

    public function testGetRelatedDocumentsByThread(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossierA = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierB = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentA = DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossierA],
            'threadId' => 123,
        ]);
        $documentNumberB = 'foo-456';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossierA],
            'threadId' => 123,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('789'),
            'dossiers' => [$dossierA],
            'threadId' => 456,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('999'),
            'dossiers' => [$dossierB],
            'threadId' => 123,
        ]);

        /**
         * @var QueryBuilder $queryBuilder
         */
        $queryBuilder = $this->documentRepository->getRelatedDocumentsByThread(
            $dossierA,
            $documentA,
        );

        /**
         * @var array<array-key, Document> $result
         */
        $result = $queryBuilder->getQuery()->getResult();

        self::assertCount(1, $result);
        self::assertSame($documentNumberB, $result[0]->getdocumentNumber()->toString());
    }

    public function testGetRelatedDocumentsByFamily(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossierA = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierB = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentA = DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossierA],
            'familyId' => 123,
        ]);
        $documentNumberB = 'foo-456';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossierA],
            'familyId' => 123,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('789'),
            'dossiers' => [$dossierA],
            'familyId' => 456,
        ]);
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('999'),
            'dossiers' => [$dossierB],
            'familyId' => 123,
        ]);

        /**
         * @var QueryBuilder $queryBuilder
         */
        $queryBuilder = $this->documentRepository->getRelatedDocumentsByFamily(
            $dossierA,
            $documentA,
        );

        /**
         * @var array<array-key, Document> $result
         */
        $result = $queryBuilder->getQuery()->getResult();

        self::assertCount(1, $result);
        self::assertSame($documentNumberB, $result[0]->getdocumentNumber()->toString());
    }

    public function testGetRevokedDocumentsInPublicDossiers(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossierA = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $dossierB = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::CONCEPT]);

        $documentNumberA = 'foo-123';
        $docA = DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossierA],
        ]);
        $docA->withdraw(DocumentWithdrawReason::DATA_IN_DOCUMENT, '');
        save($docA);

        $documentNumberB = 'foo-456';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossierA],
            'suspended' => true,
        ]);

        // This one should not be matched, not suspended and not withdrawn
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('789'),
            'dossiers' => [$dossierA],
            'suspended' => false,
        ]);

        // This one should not be matched, not a public dossier
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('999'),
            'dossiers' => [$dossierB],
            'suspended' => true,
        ]);

        /**
         * @var array<array-key, Document> $result
         */
        $result = $this->documentRepository->getRevokedDocumentsInPublicDossiers();

        self::assertCount(2, $result);
        self::assertSame($documentNumberA, $result[0]->getdocumentNumber()->toString());
        self::assertSame($documentNumberB, $result[1]->getdocumentNumber()->toString());
    }

    public function testGetDocumentSearchEntry(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $documentNumber = DocumentNumber::fromString('foo-123');
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossier],
            'fileInfo' => FileInfoFactory::createOne([
                'uploaded' => true,
            ]),
        ]);

        $result = $this->documentRepository->getDocumentSearchEntry($documentNumber);

        self::assertNotNull($result);
        self::assertInstanceOf(DocumentNumber::class, $result->documentNumber);
        self::assertSame($documentNumber->toString(), $result->documentNumber->toString());
    }

    public function testFindByDocumentNumber(): void
    {
        $documentNumber = DocumentNumber::fromString('foo-123');

        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
        ]);

        $result = $this->documentRepository->findByDocumentNumber($documentNumber);

        self::assertNotNull($result);
        self::assertEquals($documentNumber, $result->getDocumentNumber());
    }

    public function testGetAllDocumentNumbersForDossier(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentNumberA = 'foo-123';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossier],
        ]);

        $documentNumberB = 'foo-456';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossier],
        ]);

        $result = $this->documentRepository->getAllDocumentNumbersForDossier($dossier);

        self::assertContainsOnlyInstancesOf(DocumentNumber::class, $result);
        self::assertEqualsCanonicalizing(
            [$documentNumberA, $documentNumberB],
            array_map(
                static fn (DocumentNumber $documentNumber): string => $documentNumber->toString(),
                $result,
            ),
        );
    }

    public function testGetDossierDocumentsQueryBuilder(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentNumber = 'foo-123';
        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossier],
        ]);

        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
        ]);

        $result = $this->documentRepository->getAllDossierDocumentsWithDossiers($dossier);

        self::assertCount(1, $result);
        self::assertSame($documentNumber, $result[0]->getdocumentNumber()->toString());
    }

    public function testFindOneByDossierAndDocumentId(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentId = DocumentId::create('foo.123');
        DocumentFactory::createOne([
            'documentId' => $documentId,
            'dossiers' => [$dossier],
        ]);

        $result = $this->documentRepository->findOneByDossierAndDocumentId($dossier, $documentId);

        self::assertNotNull($result);
        self::assertEquals($documentId, $result->getDocumentId());
    }

    public function testFindOneByDossierNumberAndDocumentNumber(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentNumber = 'foo-123';
        $document = DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossier],
        ]);

        $result = $this->documentRepository->findOneByDossierNumberAndDocumentNumber(
            $dossier->getDocumentPrefix(),
            $dossier->getDossierNumber(),
            DocumentNumber::fromUnnormalizedString($documentNumber),
        );

        self::assertSame($document, $result);
    }

    public function testFindOneByDossierAndId(): void
    {
        $organisation = OrganisationFactory::createOne();
        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $document = DocumentFactory::createOne([
            'documentId' => DocumentId::create('FOO.123'),
            'dossiers' => [$dossier],
        ]);

        $result = $this->documentRepository->findOneByDossierAndId($dossier, $document->getId());

        self::assertSame($document, $result);
    }

    public function testGetDossierDocumentsForPaginationQueryBuilder(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);

        $documentNumberA = 'foo-123';
        $documentNumberB = 'foo-456';

        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('123'),
            'dossiers' => [$dossier],
            'documentDate' => PlainDate::today(),
        ]);

        DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo'),
            'documentId' => DocumentId::create('456'),
            'dossiers' => [$dossier],
            'documentDate' => PlainDate::today()->addDays(1),
        ]);

        /**
         * @var list<Document> $result
         */
        $result = $this->documentRepository->getDossierDocumentsForPaginationQuery($dossier)->getResult();

        self::assertCount(2, $result);
        self::assertSame($documentNumberA, $result[0]->getdocumentNumber()->toString());
        self::assertSame($documentNumberB, $result[1]->getdocumentNumber()->toString());
    }

    #[WithStory(WooIndexWooDecisionStory::class)]
    public function testGetPublishedDocumentsIterable(): void
    {
        $iterable = $this->documentRepository->getPublishedDocumentsIterable();

        /** @var list<Document> $allDocuments */
        $allDocuments = iterator_to_array($iterable, false);

        /** @var non-empty-list<Document> $documents */
        $documents = [
            ...WooIndexWooDecisionStory::getPool('documents-1'),
            ...WooIndexWooDecisionStory::getPool('documents-2'),
        ];

        $expectedDocumentUuids = array_map(
            static fn (Document $document): string => $document->getId()->toRfc4122(),
            $documents,
        );

        $this->assertCount(20, $allDocuments);
        foreach ($allDocuments as $document) {
            $this->assertContains($document->getId()->toRfc4122(), $expectedDocumentUuids);
        }
    }

    public function testGetDocumentInquiryNumbers(): void
    {
        $documentNumber = 'foo-xx-123';
        $document = DocumentFactory::createOne([
            'publicationContext' => PublicationContext::fromString('foo-xx'),
            'documentId' => DocumentId::create('123'),
        ]);

        InquiryFactory::createOne([
            'inquiryNumber' => $inquiryNumber = 'FOO-123',
            'documents' => [$document],
        ]);

        $documentInquiryNumbers = $this->documentRepository->getDocumentInquiryNumbers(
            DocumentNumber::fromUnnormalizedString(strtoupper($documentNumber)),
        );

        self::assertFalse($documentInquiryNumbers->isDocumentNotFound());
        self::assertTrue($document->getId()->equals($documentInquiryNumbers->documentId));
        self::assertEquals($documentInquiryNumbers->inquiryNumbers->values, [$inquiryNumber]);
    }

    public function testGetPublicInquiryDocumentsWithDossiers(): void
    {
        $organisation = OrganisationFactory::createOne();

        $dossierA = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $documentA1 = DocumentFactory::createOne(['dossiers' => [$dossierA]]);
        $documentA2 = DocumentFactory::createOne(['dossiers' => [$dossierA]]);

        $dossierB = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::PUBLISHED]);
        $documentB1 = DocumentFactory::createOne(['dossiers' => [$dossierB]]);

        $dossierConcept = WooDecisionFactory::createOne(['organisation' => $organisation, 'status' => DossierStatus::CONCEPT]);
        $documentConcept = DocumentFactory::createOne(['dossiers' => [$dossierConcept]]);

        $inquiry = InquiryFactory::createOne([
            'inquiryNumber' => 'FOO-123',
            'dossiers' => [
                $dossierA,
                $dossierB,
                $dossierConcept,
            ],
            'documents' => [
                $documentA1,
                $documentA2,
                $documentB1,
                $documentConcept,
            ],
            'organisation' => $organisation,
        ]);

        self::assertEqualsCanonicalizing(
            [
                $documentA1->getId(),
                $documentA2->getId(),
                $documentB1->getId(),
                // Important: the document from the concept dossier must be excluded!
            ],
            array_map(
                static fn (Document $document): Uuid => $document->getId(),
                $this->documentRepository->getPublicInquiryDocumentsWithDossiers($inquiry),
            ),
        );
    }

    public function testFindByDossierAndExternalId(): void
    {
        $externalId = $this->getFaker()->externalId();

        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'externalId' => $externalId,
        ]);

        $result = $this->documentRepository->findByDossierAndExternalId($dossier, $externalId);

        self::assertEquals($externalId, $result?->getExternalId());
    }

    public function testFindByDossierAndExternalIdWhenNotLinkedReturnsNull(): void
    {
        $externalId = $this->getFaker()->externalId();

        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'externalId' => $externalId,
        ]);

        $result = $this->documentRepository->findByDossierAndExternalId($dossier, $externalId);

        self::assertNull($result);
    }

    public function testFindByExternalIdsFindsDocumentsLinkedToAnotherDossier(): void
    {
        $externalId = $this->getFaker()->externalId();
        $document = DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::createOne()],
            'externalId' => $externalId,
        ]);

        $result = $this->documentRepository->findByExternalIds([$externalId]);

        self::assertCount(1, $result);
        foreach ($result as $foundDocument) {
            self::assertSame($document->getId(), $foundDocument->getId());
        }
    }

    public function testHasIncompleteDocumentsReturnsFalseForCompleteDocuments(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('001'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('002'),
            'judgement' => Judgement::NOT_PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueForMissingJudgement(): void
    {
        $dossier = WooDecisionFactory::createOne();

        // Create document manually since setJudgement requires non-null but property is nullable
        $document = new Document();
        $document->setPublicationContext(PublicationContext::fromString('doc'));
        $document->setDocumentId(DocumentId::create('001'));
        $document->setFileInfo(FileInfoFactory::createOne(['uploaded' => true]));
        $document->addDossier($dossier);

        $this->documentRepository->save($document, true);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueForPublicDocumentWithoutFile(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('001'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueForPartialPublicDocumentWithoutFile(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('001'),
            'judgement' => Judgement::PARTIAL_PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseForWithdrawnDocumentWithoutFile(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::new()
            ->withdrawn()
            ->create([
                'dossiers' => [$dossier],
                'publicationContext' => PublicationContext::fromString('doc'),
                'documentId' => DocumentId::create('001'),
                'judgement' => Judgement::PUBLIC,
            ]);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseForSuspendedDocumentWithoutFile(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('001'),
            'judgement' => Judgement::PUBLIC,
            'suspended' => true,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseForAlreadyPublicDocumentWithoutFile(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('001'),
            'judgement' => Judgement::ALREADY_PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseForNotPublicDocumentWithoutFile(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('001'),
            'judgement' => Judgement::NOT_PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueForIncompleteReferredDocument(): void
    {
        $dossier = WooDecisionFactory::createOne();

        $referredDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('referred'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        $mainDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('main'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $mainDocument->addRefersTo($referredDocument);
        $this->documentRepository->save($mainDocument, true);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueForMultipleLevelsOfReferrals(): void
    {
        $dossier = WooDecisionFactory::createOne();

        $deepReferredDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('incomplete'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        $middleDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('middle'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $mainDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('main'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $middleDocument->addRefersTo($deepReferredDocument);
        $this->documentRepository->save($middleDocument, true);

        $mainDocument->addRefersTo($middleDocument);
        $this->documentRepository->save($mainDocument, true);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseWhenReferredDocumentIsComplete(): void
    {
        $dossier = WooDecisionFactory::createOne();

        $referredDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('referred'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $mainDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('main'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $mainDocument->addRefersTo($referredDocument);
        $this->documentRepository->save($mainDocument, true);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueForMultipleIncompleteDocuments(): void
    {
        $dossier = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('incomplete'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('002'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseForDifferentDossier(): void
    {
        $dossierA = WooDecisionFactory::createOne();
        $dossierB = WooDecisionFactory::createOne();

        DocumentFactory::createOne([
            'dossiers' => [$dossierB],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('incomplete'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossierA->getId()));
    }

    public function testHasIncompleteDocumentsReturnsTrueWhenReferredDocumentHasMissingJudgement(): void
    {
        $dossier = WooDecisionFactory::createOne();

        // Create referred document manually with null judgement
        $referredDocument = new Document();
        $referredDocument->setPublicationContext(PublicationContext::fromString('doc'));
        $referredDocument->setDocumentId(DocumentId::create('referred'));
        $referredDocument->setFileInfo(FileInfoFactory::createOne(['uploaded' => true]));
        $referredDocument->addDossier($dossier);
        $this->documentRepository->save($referredDocument, true);

        $mainDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('main'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $mainDocument->addRefersTo($referredDocument);
        $this->documentRepository->save($mainDocument, true);

        self::assertTrue($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsReturnsFalseForComplexScenarioWithAllComplete(): void
    {
        $dossier = WooDecisionFactory::createOne();

        // Create multiple referred documents, all complete
        $referred1 = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc-ref'),
            'documentId' => DocumentId::create('1'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $referred2 = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc-ref'),
            'documentId' => DocumentId::create('2'),
            'judgement' => Judgement::NOT_PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        $referred3 = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc-ref'),
            'documentId' => DocumentId::create('3'),
            'judgement' => Judgement::PUBLIC,
            'suspended' => true,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => false]),
        ]);

        $mainDocument = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('main'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $mainDocument->addRefersTo($referred1);
        $mainDocument->addRefersTo($referred2);
        $mainDocument->addRefersTo($referred3);
        $this->documentRepository->save($mainDocument, true);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testHasIncompleteDocumentsHandlesCircularReferrals(): void
    {
        $dossier = WooDecisionFactory::createOne();

        $doc1 = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('1'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        $doc2 = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => PublicationContext::fromString('doc'),
            'documentId' => DocumentId::create('2'),
            'judgement' => Judgement::PUBLIC,
            'fileInfo' => FileInfoFactory::createOne(['uploaded' => true]),
        ]);

        // Create circular reference
        $doc1->addRefersTo($doc2);
        $doc2->addRefersTo($doc1);
        $this->documentRepository->save($doc1, true);
        $this->documentRepository->save($doc2, true);

        self::assertFalse($this->documentRepository->hasIncompleteDocumentsForDossier($dossier->getId()));
    }

    public function testFindExistingExternalIds(): void
    {
        $organisation = OrganisationFactory::createOne();
        $dossier = WooDecisionFactory::createOne(['organisation' => $organisation]);

        $existingId1 = ExternalId::create('existing-1');
        $existingId2 = ExternalId::create('existing-2');
        $nonExisting = ExternalId::create('non-existing');

        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'externalId' => $existingId1,
        ]);
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'externalId' => $existingId2,
        ]);

        $result = $this->documentRepository->findExistingExternalIds([
            $existingId1,
            $nonExisting,
            $existingId2,
        ]);

        self::assertCount(2, $result);
        self::assertContains('existing-1', $result);
        self::assertContains('existing-2', $result);
    }

    public function testCountDocumentsWithoutFileName(): void
    {
        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
        ]);
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'fileInfo' => FileInfoFactory::new(['name' => null]),
        ]);
        DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::new()->concept()->create()],
            'fileInfo' => FileInfoFactory::new(['name' => null]),
        ]);

        self::assertSame(1, $this->documentRepository->countDocumentsWithoutFileName());
    }

    public function testCountDocumentsWithoutFileNameWhenEmpty(): void
    {
        DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::createOne()],
            'fileInfo' => FileInfoFactory::new(['name' => '']),
        ]);

        self::assertSame(1, $this->documentRepository->countDocumentsWithoutFileName());
    }

    public function testCountDocumentsWithoutDocumentDate(): void
    {
        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
        ]);
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'documentDate' => null,
        ]);
        DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::new()->concept()->create()],
            'documentDate' => null,
        ]);

        self::assertSame(1, $this->documentRepository->countDocumentsWithoutDocumentDate());
    }

    public function testGetDocumentsWithoutFileName(): void
    {
        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
        ]);
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'fileInfo' => FileInfoFactory::new(['name' => null]),
        ]);
        DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::new()->concept()->create()],
            'fileInfo' => FileInfoFactory::new(['name' => null]),
        ]);

        $rows = $this->documentRepository->getDocumentsWithoutFileName(100);

        self::assertCount(1, $rows);
        self::assertSame($document->getId(), $rows[0]->getId());
    }

    public function testGetDocumentsWithoutFileNameWhenEmpty(): void
    {
        $document = DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::createOne()],
            'fileInfo' => FileInfoFactory::new(['name' => '']),
        ]);

        $rows = $this->documentRepository->getDocumentsWithoutFileName(100);

        self::assertCount(1, $rows);
        self::assertSame($document->getId(), $rows[0]->getId());
    }

    public function testGetDocumentsWithoutDocumentDate(): void
    {
        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
        ]);
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'documentDate' => null,
        ]);
        DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::new()->concept()->create()],
            'documentDate' => null,
        ]);

        $rows = $this->documentRepository->getDocumentsWithoutDocumentDate(100);

        self::assertCount(1, $rows);
        self::assertSame($document->getId(), $rows[0]->getId());
    }

    public function testCountDocumentsWithUnnormalizedDocumentId(): void
    {
        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
        ]);
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
        ]);

        self::fromContainer(EntityManagerInterface::class)->getConnection()->executeStatement(
            'UPDATE document SET document_id = :documentId WHERE id = :id',
            [
                'documentId' => $this->getFaker()->regexify('[A-Z]{8}'),
                'id' => $document->getId()->toRfc4122(),
            ],
        );

        self::assertSame(1, $this->documentRepository->countDocumentsWithUnnormalizedDocumentId());
    }

    public function testGetDocumentsWithUnnormalizedDocumentId(): void
    {
        $documentId = $this->getFaker()->regexify('[a-z]{8}');
        $unnormalizedDocumentId = strtoupper($documentId);

        $dossier = WooDecisionFactory::createOne();
        DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'documentId' => DocumentId::create($documentId),
            'publicationContext' => $this->getFaker()->publicationContext(),
        ]);
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'publicationContext' => $this->getFaker()->publicationContext(),
        ]);
        DocumentFactory::createOne([
            'dossiers' => [WooDecisionFactory::createOne()],
            'documentId' => DocumentId::create($documentId),
            'publicationContext' => $this->getFaker()->publicationContext(),
        ]);

        self::fromContainer(EntityManagerInterface::class)->getConnection()->executeStatement(
            'UPDATE document SET document_id = :documentId WHERE id = :id',
            [
                'documentId' => $unnormalizedDocumentId,
                'id' => $document->getId()->toRfc4122(),
            ],
        );

        self::assertSame(
            [
                [
                    'document_prefix' => $dossier->getDocumentPrefix(),
                    'dossier_number' => $dossier->getDossierNumber(),
                    'document_id' => $unnormalizedDocumentId,
                    'normalized_document_id' => $documentId,
                    'collisions' => $documentId,
                ],
            ],
            $this->documentRepository->getDocumentsWithUnnormalizedDocumentId(100),
        );
    }
}
