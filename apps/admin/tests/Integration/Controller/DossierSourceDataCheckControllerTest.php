<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller;

use Admin\Tests\Integration\AdminWebTestCase;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\Response;

final class DossierSourceDataCheckControllerTest extends AdminWebTestCase
{
    public function testPlatformAdminSeesDossierWithoutSubject(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->asPlatformAdmin()
            ->isEnabled()
            ->create();

        $dossier = WooDecisionFactory::createOne(['subject' => null]);

        $client->loginUser($user, 'balie')->request('GET', '/balie/data-checks/dossier-source-data');

        self::assertResponseIsSuccessful();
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
            ->request('GET', '/balie/data-checks/dossier-source-data');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
