<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Shared\Domain\Publication\Dossier\AbstractDossier;
use Shared\Domain\Publication\Dossier\Type\WooDecision\Document\Document;
use Shared\Service\RabbitMq\RabbitMqManagementClient;
use Shared\Service\RabbitMq\RabbitMqManagementException;
use Shared\Service\RabbitMq\RabbitMqQueue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class StatsController extends AbstractController
{
    public const string ROUTE_NAME_STATS = 'app_admin_stats';

    public function __construct(
        protected EntityManagerInterface $doctrine,
        protected RabbitMqManagementClient $rabbitMqManagementClient,
    ) {
    }

    #[Route('/balie/stats', self::ROUTE_NAME_STATS, methods: ['GET'])]
    #[IsGranted('AuthMatrix.stat.read')]
    public function stats(): Response
    {
        return $this->render('admin/stats/index.html.twig', [
            'document_count' => $this->doctrine->getRepository(Document::class)->count([]),
            'dossier_count' => $this->doctrine->getRepository(AbstractDossier::class)->count([]),
            'page_count' => $this->doctrine->getRepository(Document::class)->pagecount(),
            'rabbitmq_queues' => $this->getRabbitMqQueues(),
        ]);
    }

    /**
     * @return list<RabbitMqQueue>
     */
    private function getRabbitMqQueues(): array
    {
        try {
            return $this->rabbitMqManagementClient->getQueues();
        } catch (RabbitMqManagementException) {
            return [];
        }
    }
}
