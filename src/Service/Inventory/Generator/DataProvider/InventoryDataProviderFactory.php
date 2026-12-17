<?php

declare(strict_types=1);

namespace Shared\Service\Inventory\Generator\DataProvider;

use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentRepository;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Inquiry\Inquiry;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Service\Inventory\Generator\DossierInventoryDocumentUrlStrategy;
use Shared\Service\Inventory\Generator\InquiryInventoryDocumentUrlStrategy;

readonly class InventoryDataProviderFactory
{
    public function __construct(
        private DocumentRepository $documentRepository,
        private DossierInventoryDocumentUrlStrategy $dossierUrlStrategy,
        private InquiryInventoryDocumentUrlStrategy $inquiryUrlStrategy,
    ) {
    }

    public function forWooDecision(WooDecision $wooDecision): WooDecisionInventoryDataProvider
    {
        return new WooDecisionInventoryDataProvider(
            $wooDecision,
            $this->documentRepository->getAllDossierDocumentsWithDossiers($wooDecision),
            $this->dossierUrlStrategy,
        );
    }

    public function forInquiry(Inquiry $inquiry): InquiryInventoryDataProvider
    {
        return new InquiryInventoryDataProvider(
            $inquiry,
            $this->documentRepository->getPublicInquiryDocumentsWithDossiers($inquiry),
            $this->inquiryUrlStrategy,
        );
    }
}
