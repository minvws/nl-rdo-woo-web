<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller;

use Admin\Tests\Integration\AdminWebTestCase;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\Response;

final class DocumentSourceDataCheckControllerTest extends AdminWebTestCase
{
    public function testPlatformAdminSeesDocumentWithoutDocumentDate(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->asPlatformAdmin()
            ->isEnabled()
            ->create();

        $dossier = WooDecisionFactory::createOne();
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'documentDate' => null,
        ]);

        $client->loginUser($user, 'balie')->request('GET', '/balie/data-checks/document-source-data');

        self::assertResponseIsSuccessful();
        self::assertAnySelectorTextContains('td', $document->getDocumentNumber()->toString());
        self::assertAnySelectorTextContains('td a', $dossier->getDossierNumber());
    }

    public function testNonPlatformAdminIsDenied(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->asDossierAdmin()
            ->isEnabled()
            ->create();

        $client->loginUser($user, 'balie')
            ->request('GET', '/balie/data-checks/document-source-data');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
