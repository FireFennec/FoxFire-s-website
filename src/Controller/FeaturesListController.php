<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\WebsiteFeature;
use App\Form\Features\CreateFeatureForm;
use App\Repository\WebsiteFeatureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\PaginationService;

/**
 * Manages website features, including their listing, creation,
 * editing, viewing, and deletion.
 */
#[Route('/feature')]
class FeaturesListController extends AbstractController
{
    /**
     * Displays website features grouped by completion status.
     */
    #[Route('/list', name: 'app_FeaturesList_featureListMenu', methods: ['GET'])]
    public function featuresListMenu(
        Request $request,
        WebsiteFeatureRepository $repository,
        PaginationService $paginationService
    ): Response {
        $toDoFeatures = $paginationService->paginate(
            $repository->createToDoQueryBuilder(),
            $request->query->getInt('toDoPage', 1),
            10
        );

        $completedFeatures = $paginationService->paginate(
            $repository->createCompletedQueryBuilder(),
            $request->query->getInt('completedPage', 1),
            10
        );

        return $this->render('webFeatures/featuresListMenu.html.twig', [
            'completedFeatures' => $completedFeatures,
            'toDoFeatures' => $toDoFeatures,
        ]);
    }

    /**
     * Displays detailed information about a specific website feature.
     */
    #[Route('/{id<\d+>}', name: 'app_FeatureList_featureInfoShow', methods: ['GET'])]
    public function featureInfoShow(WebsiteFeature $feature): Response
    {
        return $this->render('webFeatures/featuresInfoShow.html.twig', [
            'feature' => $feature,
        ]);
    }

    /**
     * Displays and processes the form for creating a new website feature.
     */
    #[Route('/createFeature', name: 'app_featureList_createFeature')]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function createFeature(Request $request, EntityManagerInterface $entityManager): Response
    {
        $feature = new WebsiteFeature();

        $form = $this->createForm(CreateFeatureForm::class, $feature, [
            'submit_label' => 'Create Feature',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($feature);
            $entityManager->flush();

            return $this->redirectToRoute('app_FeatureList_featureInfoShow', ['id' => $feature->getId()]);
        }

        return $this->render('webFeatures/createFeature.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Displays and processes the form for editing an existing website feature.
     */
    #[Route('/editFeature/{id<\d+>}', name: 'app_featureList_editFeature')]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function editFeature(
        WebsiteFeature $feature,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(CreateFeatureForm::class, $feature, [
            'submit_label' => 'Edit Feature',
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_FeatureList_featureInfoShow', [
                'id' => $feature->getId(),
            ]);
        }

        return $this->render('webFeatures/editFeature.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Deletes an existing website feature after validating the CSRF token.
     */
    #[Route('/deleteFeature/{id<\d+>}', name: 'app_featureDelete', methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function deleteFeature(
        WebsiteFeature $feature,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete_feature_' . $feature->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($feature);
        $entityManager->flush();

        return $this->redirectToRoute('app_FeaturesList_featureListMenu');
    }
}
