<?php

declare(strict_types=1);

namespace WooMinVWS\Service;

use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Domain\Publication\PublicUrlBuilder;
use Shared\Service\RevokedUrl\RevokedDocumentUrlProvider;
use WooMinVWS\Controller\LegacyDocumentController;

readonly class LegacyRevokedDocumentUrlProvider implements RevokedDocumentUrlProvider
{
    public function __construct(
        private PublicUrlBuilder $publicUrlBuilder,
    ) {
    }

    public function getUrls(Document $document, WooDecision $wooDecision): iterable
    {
        yield $this->publicUrlBuilder->buildUrlFromRoute(LegacyDocumentController::ROUTE_NAME_LEGACY_DOCUMENT_DETAIL, [
            'dossierNumber' => $wooDecision->getDossierNumber(),
            'documentNumber' => $document->getDocumentNumber()->toString(),
        ]);
    }
}
