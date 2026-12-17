<?php

declare(strict_types=1);

namespace Shared\Service\RevokedUrl;

use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\ValueObject\Url;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('woo_platform.revoked_document_url_provider')]
interface RevokedDocumentUrlProvider
{
    /**
     * @return iterable<array-key,Url>
     */
    public function getUrls(Document $document, WooDecision $wooDecision): iterable;
}
