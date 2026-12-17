<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller\Dossier\WooDecision;

use Admin\Tests\Integration\AdminWebTestCase;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Decision\DecisionType;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Judgement;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Tests\Factory\DocumentFactory;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\DomCrawler\Crawler;

use function sprintf;

final class DocumentControllerTest extends AdminWebTestCase
{
    public function testShouldShowTheWithdrawActionForADocumentOfADossierNotCreatedByApi(): void
    {
        $crawler = $this->requestDocumentPage(createdByApi: false);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('[data-e2e-name="retract"]'));
    }

    public function testShouldNotShowTheWithdrawActionForADocumentOfADossierCreatedByApi(): void
    {
        $crawler = $this->requestDocumentPage(createdByApi: true);

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-e2e-name="retract"]'));
    }

    private function requestDocumentPage(bool $createdByApi): Crawler
    {
        $client = static::createClient();
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        /** @var WooDecision $dossier */
        $dossier = WooDecisionFactory::new()->published()->create([
            'decision' => DecisionType::PUBLIC,
            'organisation' => $user->getOrganisation(),
            'externalId' => $createdByApi ? $this->getFaker()->externalId() : null,
        ]);
        $document = DocumentFactory::createOne([
            'dossiers' => [$dossier],
            'judgement' => Judgement::PUBLIC,
        ]);

        return $client
            ->loginUser($user, 'balie')
            ->request('GET', sprintf(
                '/balie/dossier/woodecision/document/summary/%s/%s/%s',
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
                $document->getDocumentNumber(),
            ));
    }
}
