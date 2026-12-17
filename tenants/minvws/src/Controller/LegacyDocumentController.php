<?php

declare(strict_types=1);

namespace WooMinVWS\Controller;

use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Exception\ViewingNotAllowedException;
use Shared\Service\Security\DossierVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

// Redirects old dossier urls (without prefixes in the url) to the new urls
class LegacyDocumentController extends AbstractController
{
    public const string ROUTE_NAME_LEGACY_DOCUMENT_DETAIL = 'app_legacy_document_detail';

    #[Route('/dossier/{dossierNumber}/document/{documentNumber}', self::ROUTE_NAME_LEGACY_DOCUMENT_DETAIL, methods: ['GET'], priority: -1)]
    public function detail(
        #[MapEntity(mapping: ['dossierNumber' => 'dossierNumber'])] WooDecision $dossier,
        #[MapEntity(mapping: ['documentNumber' => 'documentNumber'])] Document $document,
    ): RedirectResponse {
        $this->validateAccess($dossier, $document);
        $documentNumber = $document->getDocumentNumber()->toString();

        return $this->redirectToRoute(
            'app_document_detail',
            [
                'documentPrefix' => $dossier->getDocumentPrefix(),
                'dossierNumber' => $dossier->getDossierNumber(),
                'documentNumber' => $documentNumber,
            ],
            301,
        );
    }

    private function validateAccess(WooDecision $dossier, Document $document): void
    {
        if (! $document->getDossiers()->contains($dossier)) {
            throw ViewingNotAllowedException::forDossierOrDocument();
        }

        $this->denyAccessUnlessGranted(DossierVoter::VIEW, $document);
    }
}
