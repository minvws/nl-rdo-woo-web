<?php

declare(strict_types=1);

namespace PublicationApi\Api\Dossier\WooDecision\Uploads\Document;

use Psr\Http\Message\StreamFactoryInterface;
use PublicationApi\Api\ExternalIdFactory;
use PublicationApi\Api\UuidFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class WooDecisionUploadDocumentRequestDtoFactory
{
    public function __construct(
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function __invoke(
        Request $request,
        string $organisationId,
        string $dossierExternalId,
        string $documentExternalId,
    ): WooDecisionUploadDocumentRequestDto {
        return new WooDecisionUploadDocumentRequestDto(
            $this->streamFactory->createStreamFromResource($request->getContent(asResource: true)),
            UuidFactory::create($organisationId),
            ExternalIdFactory::create($dossierExternalId),
            ExternalIdFactory::create($documentExternalId),
        );
    }
}
