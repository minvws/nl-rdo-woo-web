<?php

declare(strict_types=1);

namespace Shared\Service;

use Generator;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\DocumentRepository;
use Shared\Domain\Publication\PublicUrlBuilder;
use Shared\Service\RevokedUrl\RevokedDocumentUrlProvider;
use Shared\ValueObject\Url;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

readonly class RevokedUrlService
{
    /**
     * @param iterable<RevokedDocumentUrlProvider> $revokedDocumentUrlProviders
     */
    public function __construct(
        private DocumentRepository $documentRepository,
        private PublicUrlBuilder $publicUrlBuilder,
        #[AutowireIterator('woo_platform.revoked_document_url_provider')]
        private iterable $revokedDocumentUrlProviders,
    ) {
    }

    /**
     * @return Generator<array-key,string>
     */
    public function getUrls(): Generator
    {
        $revokedDocuments = $this->documentRepository->getRevokedDocumentsInPublicDossiers();
        foreach ($revokedDocuments as $document) {
            foreach ($this->getDocumentUrls($document) as $url) {
                yield $url->toString();
            }
        }
    }

    /**
     * Note: some of the generated URLs depend on a file being uploaded, which might not always be the case.
     * They are included anyway, as the file might previously have been available (before suspend / withdraw).
     *
     * @return Generator<array-key,Url>
     */
    private function getDocumentUrls(Document $document): Generator
    {
        foreach ($document->getDossiers() as $dossier) {
            if ($dossier->getStatus()->isConceptOrScheduled()) {
                continue;
            }

            yield $this->publicUrlBuilder->buildUrlFromRoute('app_document_detail', [
                'documentPrefix' => $dossier->getDocumentPrefix(),
                'dossierNumber' => $dossier->getDossierNumber(),
                'documentNumber' => $document->getDocumentNumber()->toString(),
            ]);

            foreach ($this->revokedDocumentUrlProviders as $revokedDocumentUrlProvider) {
                yield from $revokedDocumentUrlProvider->getUrls($document, $dossier);
            }
        }
    }
}
