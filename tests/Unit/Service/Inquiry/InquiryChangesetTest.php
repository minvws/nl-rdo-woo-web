<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\Service\Inquiry;

use Mockery;
use Shared\Domain\Organisation\Organisation;
use Shared\Service\Inquiry\DocumentInquiryNumbers;
use Shared\Service\Inquiry\InquiryChangeset;
use Shared\Service\Inquiry\InquiryNumbers;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\Uid\Uuid;

class InquiryChangesetTest extends UnitTestCase
{
    private InquiryChangeset $changeset;

    protected function setUp(): void
    {
        $organisation = Mockery::mock(Organisation::class);

        $this->changeset = new InquiryChangeset(
            $organisation,
        );

        parent::setUp();
    }

    public function testAllAddedChangesAreStored(): void
    {
        // Has no linked inquiries yet, so should be linked twice
        $docId123 = Uuid::v6();
        $this->changeset->updateInquiryNumbersForDocument(
            new DocumentInquiryNumbers($docId123, InquiryNumbers::empty()),
            new InquiryNumbers(['case-1', 'case-2']),
        );

        // Has two new inquiry links (case-1 and case-3), one unmodified/existing (case-2) and one removed ('case-4')
        $docId456 = Uuid::v6();
        $this->changeset->updateInquiryNumbersForDocument(
            new DocumentInquiryNumbers($docId456, new InquiryNumbers(['case-2', 'case-4'])),
            new InquiryNumbers(['case-1', 'case-2', 'case-3']),
        );

        self::assertEquals(
            [
                'case-1' => [
                    'add_documents' => [$docId123, $docId456],
                    'del_documents' => [],
                    'add_dossiers' => [],
                ],
                'case-2' => [
                    'add_documents' => [$docId123],
                    'del_documents' => [],
                    'add_dossiers' => [],
                ],
                'case-3' => [
                    'add_documents' => [$docId456],
                    'del_documents' => [],
                    'add_dossiers' => [],
                ],
                'case-4' => [
                    'add_documents' => [],
                    'del_documents' => [$docId456],
                    'add_dossiers' => [],
                ],
            ],
            $this->changeset->getChanges(),
        );
    }
}
