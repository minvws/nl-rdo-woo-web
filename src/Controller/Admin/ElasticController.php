<?php

declare(strict_types=1);

namespace Shared\Controller\Admin;

use Huluti\BreadcrumbsBundle\Model\Breadcrumbs;
use Shared\Domain\Search\Index\ElasticIndex\ElasticIndexManager;
use Shared\Domain\Search\Index\Rollover\EntityCounter;
use Shared\Domain\Search\Index\Rollover\RolloverService;
use Shared\Domain\Search\Index\Rollover\ViewModel\EntityStatisticsFactory;
use Shared\Domain\Search\Index\Rollover\ViewModel\IndexingQueueStatusFactory;
use Shared\Form\Elastic\ActivateIndexType;
use Shared\Form\Elastic\DeleteIndexType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

use function reset;

class ElasticController extends AbstractController
{
    public const string ROUTE_NAME_ELASTIC = 'app_admin_elastic';
    public const string ROUTE_NAME_ELASTIC_CREATE = 'app_admin_elastic_create';
    public const string ROUTE_NAME_ELASTIC_DETAILS = 'app_admin_elastic_details';
    public const string ROUTE_NAME_ELASTIC_DELETE = 'app_admin_elastic_delete';
    public const string ROUTE_NAME_ELASTIC_LIVE = 'app_admin_elastic_live';

    public function __construct(
        protected ElasticIndexManager $elasticIndexManager,
        protected RolloverService $rolloverService,
        protected TranslatorInterface $translator,
        protected EntityCounter $entityCounter,
        protected EntityStatisticsFactory $entityStatisticsFactory,
        protected IndexingQueueStatusFactory $indexingQueueStatusFactory,
    ) {
    }

    #[Route('/balie/elastic', self::ROUTE_NAME_ELASTIC, methods: ['GET'])]
    #[IsGranted('AuthMatrix.elastic.read')]
    public function index(): Response
    {
        $elasticIndexDetailsList = $this->elasticIndexManager->list();
        $rolloverElasticIndexDetails = $this->rolloverService->getRolloverElasticIndexDetails($elasticIndexDetailsList);
        $indexingQueueStatus = $this->indexingQueueStatusFactory->makeIndexingQueueStatus();

        $entityStatistics = null;
        if ($rolloverElasticIndexDetails !== null) {
            $entityStatistics = $this->entityStatisticsFactory->makeEntityStatistics(
                $this->entityCounter->getEntityCountComparisons($rolloverElasticIndexDetails),
                $indexingQueueStatus,
            );
        }

        return $this->render('admin/elastic/index.html.twig', [
            'elasticIndexDetailsList' => $elasticIndexDetailsList,
            'rolloverElasticIndexDetails' => $rolloverElasticIndexDetails,
            'entityStatistics' => $entityStatistics,
            'indexingQueueStatus' => $indexingQueueStatus,
        ]);
    }

    #[Route('/balie/elastic/create', self::ROUTE_NAME_ELASTIC_CREATE, methods: ['GET', 'POST'])]
    #[IsGranted('AuthMatrix.elastic.create')]
    public function create(Breadcrumbs $breadcrumbs, Request $request): Response
    {
        $breadcrumbs->addRouteItem('admin.elastic.generic', 'app_admin_elastic');
        $breadcrumbs->addItem('admin.elastic.new_rollover');

        $form = $this->createForm(FormType::class);
        $form->add('submit', SubmitType::class, ['label' => 'global.save']);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->rolloverService->initiateRollover();

            $this->addFlash('backend', ['success' => $this->translator->trans('admin.elastic.rollover_initiated')]);

            return $this->redirectToRoute('app_admin_elastic');
        }

        return $this->render('admin/elastic/create.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/balie/elastic/{indexName}/details', self::ROUTE_NAME_ELASTIC_DETAILS, methods: ['GET'])]
    #[IsGranted('AuthMatrix.elastic.read')]
    public function details(Breadcrumbs $breadcrumbs, string $indexName): Response
    {
        $breadcrumbs->addRouteItem('admin.elastic.generic', 'app_admin_elastic');
        $breadcrumbs->addItem('global.details');

        $elasticIndexDetailsList = $this->elasticIndexManager->find($indexName);
        if ($elasticIndexDetailsList === []) {
            $this->addFlash('backend', ['danger' => 'admin.elastic.invalid_index']);

            return $this->redirectToRoute('app_admin_elastic');
        }

        $elasticIndexDetails = reset($elasticIndexDetailsList);
        $indexingQueueStatus = $this->indexingQueueStatusFactory->makeIndexingQueueStatus();

        $deleteForm = $this->createForm(
            DeleteIndexType::class,
            null,
            [
                'action' => $this->generateUrl('app_admin_elastic_delete', ['indexName' => $elasticIndexDetails->name]),
            ],
        );

        return $this->render('admin/elastic/details.html.twig', [
            'elasticIndexDetails' => $elasticIndexDetails,
            'deleteForm' => $deleteForm,
            'entityStatistics' => $this->entityStatisticsFactory->makeEntityStatistics(
                $this->entityCounter->getEntityCountComparisons($elasticIndexDetails),
                $indexingQueueStatus,
            ),
            'indexingQueueStatus' => $indexingQueueStatus,
        ]);
    }

    #[Route('/balie/elastic/{indexName}/delete', self::ROUTE_NAME_ELASTIC_DELETE, methods: ['POST'])]
    #[IsGranted('AuthMatrix.elastic.update')]
    public function delete(string $indexName, Request $request): Response
    {
        $elasticIndexDetailsList = $this->elasticIndexManager->find($indexName);
        if ($elasticIndexDetailsList === []) {
            $this->addFlash('backend', ['danger' => 'admin.elastic.invalid_index']);

            return $this->redirectToRoute('app_admin_elastic');
        }

        $elasticIndexDetails = reset($elasticIndexDetailsList);
        if ($elasticIndexDetails->aliases !== []) {
            $this->addFlash('backend', ['danger' => 'admin.elastic.cannot_delete_active_index']);

            return $this->redirectToRoute('app_admin_elastic');
        }

        $form = $this->createForm(DeleteIndexType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->elasticIndexManager->delete($indexName);

            $this->addFlash(
                'backend',
                ['success' => $this->translator->trans('admin.elastic.index_deleted', ['index' => $indexName])],
            );
        }

        return $this->redirectToRoute('app_admin_elastic');
    }

    #[Route('/balie/elastic/{indexName}/live', self::ROUTE_NAME_ELASTIC_LIVE, methods: ['GET', 'POST'])]
    #[IsGranted('AuthMatrix.elastic.update')]
    public function makeLive(Breadcrumbs $breadcrumbs, Request $request, string $indexName): Response
    {
        $breadcrumbs->addRouteItem('admin.elastic.generic', 'app_admin_elastic');
        $breadcrumbs->addItem('admin.elastic.promote_to_live');

        $elasticIndexDetailsList = $this->elasticIndexManager->find($indexName);
        if ($elasticIndexDetailsList === []) {
            $this->addFlash('backend', ['danger' => 'admin.elastic.invalid_index']);

            return $this->redirectToRoute('app_admin_elastic');
        }

        $elasticIndexDetails = reset($elasticIndexDetailsList);

        $form = $this->createForm(ActivateIndexType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->rolloverService->makeLive($indexName);

            $this->addFlash('backend', ['success' => $this->translator->trans('admin.elastic.switch_initiated')]);

            return $this->redirectToRoute('app_admin_elastic');
        }

        return $this->render('admin/elastic/live.html.twig', [
            'elasticIndexDetails' => $elasticIndexDetails,
            'form' => $form,
            'entityStatistics' => $this->entityStatisticsFactory->makeEntityStatistics(
                $this->entityCounter->getEntityCountComparisons($elasticIndexDetails),
                $this->indexingQueueStatusFactory->makeIndexingQueueStatus(),
            ),
        ]);
    }
}
