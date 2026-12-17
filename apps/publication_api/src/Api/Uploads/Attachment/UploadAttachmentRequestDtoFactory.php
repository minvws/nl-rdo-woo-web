<?php

declare(strict_types=1);

namespace PublicationApi\Api\Uploads\Attachment;

use Psr\Http\Message\StreamFactoryInterface;
use PublicationApi\Api\ExternalIdFactory;
use PublicationApi\Api\UuidFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class UploadAttachmentRequestDtoFactory
{
    public function __construct(
        private StreamFactoryInterface $streamFactory,
    ) {
    }

    public function __invoke(
        Request $request,
        string $organisationId,
        string $dossierExternalId,
        string $attachmentExternalId,
    ): UploadAttachmentRequestDto {
        return new UploadAttachmentRequestDto(
            $this->streamFactory->createStreamFromResource($request->getContent(asResource: true)),
            UuidFactory::create($organisationId),
            ExternalIdFactory::create($dossierExternalId),
            ExternalIdFactory::create($attachmentExternalId),
        );
    }
}
