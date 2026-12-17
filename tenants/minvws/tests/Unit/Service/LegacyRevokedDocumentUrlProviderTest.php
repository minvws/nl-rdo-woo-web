<?php

declare(strict_types=1);

namespace WooMinVWS\Tests\Unit\Service;

use Mockery;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Domain\Publication\PublicUrlBuilder;
use Shared\Tests\Unit\UnitTestCase;
use Shared\ValueObject\Url;
use WooMinVWS\Service\LegacyRevokedDocumentUrlProvider;

use function iterator_to_array;

class LegacyRevokedDocumentUrlProviderTest extends UnitTestCase
{
    public function testGetUrls(): void
    {
        $dossierNumber = $this->getFaker()->dossierNumber();
        $documentNumber = $this->getFaker()->documentNumber();
        $url = $this->getFaker()->url();

        $wooDecision = Mockery::mock(WooDecision::class);
        $wooDecision->expects('getDossierNumber')->andReturn($dossierNumber);

        $document = Mockery::mock(Document::class);
        $document->expects('getDocumentNumber')->andReturn($documentNumber);

        $publicUrlBuilder = Mockery::mock(PublicUrlBuilder::class);
        $publicUrlBuilder->expects('buildUrlFromRoute')
            ->with('app_legacy_document_detail', [
                'dossierNumber' => $dossierNumber,
                'documentNumber' => $documentNumber->toString(),
            ])
            ->andReturn(Url::create($url));

        $legacyRevokedDocumentUrlProvider = new LegacyRevokedDocumentUrlProvider($publicUrlBuilder);

        $urls = iterator_to_array($legacyRevokedDocumentUrlProvider->getUrls($document, $wooDecision), false);

        self::assertCount(1, $urls);
        self::assertSame($url, $urls[0]->toString());
    }
}
