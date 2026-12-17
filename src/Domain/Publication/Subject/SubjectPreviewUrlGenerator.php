<?php

declare(strict_types=1);

namespace Shared\Domain\Publication\Subject;

use Shared\Controller\Public\SubjectLandingPageController;
use Shared\Domain\Publication\PublicUrlBuilder;
use Shared\ValueObject\Url;

readonly class SubjectPreviewUrlGenerator
{
    public function __construct(
        private PublicUrlBuilder $publicUrlBuilder,
    ) {
    }

    public function generatePreviewUrl(Subject $subject): ?Url
    {
        if ($subject->getLandingPageStatus() !== SubjectLandingPageStatus::CONCEPT) {
            return null;
        }

        return $this->publicUrlBuilder->buildUrlFromRoute(SubjectLandingPageController::ROUTE_NAME_SUBJECT_LANDING_PAGE_PREVIEW, [
            'id' => $subject->getId()->toRfc4122(),
            'previewToken' => $subject->getLandingPagePreviewToken()->toRfc4122(),
        ]);
    }
}
