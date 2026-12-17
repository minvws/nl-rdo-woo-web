<?php

declare(strict_types=1);

namespace Admin\Tests\Integration\Controller\Dossier;

use Admin\Tests\Integration\AdminWebTestCase;
use Shared\Domain\Publication\Dossier\DossierStatus;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Decision\DecisionType;
use Shared\Domain\Publication\Dossier\Type\WooDecision\WooDecision;
use Shared\Tests\Factory\Publication\Dossier\Type\WooDecision\WooDecisionFactory;
use Shared\Tests\Factory\UserFactory;
use Symfony\Component\DomCrawler\Crawler;

use function sprintf;

final class DossierControllerTest extends AdminWebTestCase
{
    public function testShouldLinkToTheDocumentsOfAPublishedDossierCreatedByApi(): void
    {
        $crawler = $this->requestWooDecisionPage(createdByApi: true, status: DossierStatus::PUBLISHED);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('[data-e2e-name="documents-link"]'));
    }

    public function testShouldLinkToTheDocumentsOfAConceptDossierCreatedByApi(): void
    {
        $crawler = $this->requestWooDecisionPage(createdByApi: true, status: DossierStatus::CONCEPT);

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('[data-e2e-name="documents-link"]'));
    }

    public function testShouldNotLinkToTheDocumentsOfAConceptDossierNotCreatedByApi(): void
    {
        $crawler = $this->requestWooDecisionPage(createdByApi: false, status: DossierStatus::CONCEPT);

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-e2e-name="documents-link"]'));
    }

    private function requestWooDecisionPage(bool $createdByApi, DossierStatus $status): Crawler
    {
        $client = static::createClient();
        $user = UserFactory::new()->asDossierAdmin()->isEnabled()->create();

        /** @var WooDecision $dossier */
        $dossier = WooDecisionFactory::new()->published()->create([
            'decision' => DecisionType::PUBLIC,
            'organisation' => $user->getOrganisation(),
            'externalId' => $createdByApi ? $this->getFaker()->externalId() : null,
            'status' => $status,
        ]);

        return $client
            ->loginUser($user, 'balie')
            ->request('GET', sprintf(
                '/balie/dossier/overview/%s/%s',
                $dossier->getDocumentPrefix(),
                $dossier->getDossierNumber(),
            ));
    }
}
