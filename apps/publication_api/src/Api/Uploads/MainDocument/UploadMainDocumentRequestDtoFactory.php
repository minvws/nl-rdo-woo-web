<?php

declare(strict_types=1);

namespace PublicationApi\Api\Uploads\MainDocument;

use Psr\Http\Message\StreamFactoryInterface;
use PublicationApi\Api\ExternalIdFactory;
use PublicationApi\Api\UuidFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class UploadMainDocumentRequestDtoFactory
{
    public function __construct(
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function __invoke(
        Request $request,
        string $organisationId,
        string $dossierExternalId,
    ): UploadMainDocumentRequestDto {
        return new UploadMainDocumentRequestDto(
            $this->streamFactory->createStreamFromResource($request->getContent(asResource: true)),
            UuidFactory::create($organisationId),
            ExternalIdFactory::create($dossierExternalId),
        );
    }
}
