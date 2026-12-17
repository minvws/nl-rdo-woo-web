<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller\Dossier;

use Admin\Tests\Integration\AdminWebTestCase;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\HttpFoundation\Response;

use function sprintf;

final class DossierActionControllerTest extends AdminWebTestCase
{
    public function testDeleteIsDeniedForDossierCreatedByApi(): void
    {
        $client = static::createClient();

        $user = UserFactory::new()
            ->asDossierAdmin()
            ->isEnabled()
            ->create();
        $dossier = WooDecisionFactory::new()
            ->concept()
            ->create([
                'organisation' => $user->getOrganisation(),
                'externalId' => $this->getFaker()->externalId(),
            ]);

        $client
            ->loginUser($user, 'balie')
            ->request('GET', sprintf('/balie/dossier/delete/%s/%s', $dossier->getDocumentPrefix(), $dossier->getDossierNumber()));

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
