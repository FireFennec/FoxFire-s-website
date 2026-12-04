<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\DndCharacter;
use App\Entity\User;
use App\Form\DndCharacterType;
use App\Repository\DndCharacterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\ProfilePictureService;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Handles D&D character profile management.
 */
#[Route('/dnd/character')]
#[IsGranted('ROLE_DND_PLAYER')]
final class DndCharacterController extends AbstractController
{
    /**
     * Displays available character profiles.
     */
    #[Route('', name: 'app_dnd_character_index', methods: ['GET'])]
    public function index(
        DndCharacterRepository $characterRepository
    ): Response {
        $user = $this->getCurrentUser();

        $characters = $this->isGranted('ROLE_DND_DM')
            ? $characterRepository->findBy([], ['name' => 'ASC'])
            : $characterRepository->findBy(
                ['owner' => $user],
                ['name' => 'ASC']
            );

        return $this->render('dnd/character/index.html.twig', [
            'characters' => $characters,
        ]);
    }

    /**
     * Creates a new character owned by the current user.
     */
    #[Route('/new', name: 'app_dnd_character_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $character = new DndCharacter();
        $character->setOwner($this->getCurrentUser());

        $form = $this->createForm(DndCharacterType::class, $character);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($character);
            $entityManager->flush();

            $this->addFlash('success', 'Character created successfully.');

            return $this->redirectToRoute('app_dnd_character_index');
        }

        return $this->render('dnd/character/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Edits a character owned by the current user.
     */
    #[Route('/{id<\d+>}/edit', name: 'app_dnd_character_edit', methods: ['GET', 'POST'])]
    public function edit(
        DndCharacter $character,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyUnlessOwner($character);

        $form = $this->createForm(DndCharacterType::class, $character);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Character updated successfully.');

            return $this->redirectToRoute('app_dnd_character_index');
        }

        return $this->render('dnd/character/edit.html.twig', [
            'form' => $form->createView(),
            'character' => $character,
        ]);
    }

    /**
     * Deletes a character owned by the current user.
     */
    #[Route('/{id<\d+>}/delete', name: 'app_dnd_character_delete', methods: ['POST'])]
    public function delete(
        DndCharacter $character,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyUnlessOwner($character);

        if (!$this->isCsrfTokenValid(
            'dnd_character_delete_' . $character->getId(),
            (string) $request->request->get('_token', '')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($character);
        $entityManager->flush();

        $this->addFlash('success', 'Character deleted successfully.');

        return $this->redirectToRoute('app_dnd_character_index');
    }

    /**
     * Displays the character owner's profile picture.
     */
    #[Route('/{id<\d+>}/image', name: 'app_dnd_character_image', methods: ['GET'])]
    public function image(
        DndCharacter $character,
        ProfilePictureService $profilePictureService,
        Packages $assets
    ): Response {
        if (!$this->isGranted('ROLE_DND_DM')) {
            $this->denyUnlessOwner($character);
        }

        $filename = $character->getOwner()?->getProfilePicture();

        if ($filename === null || !$profilePictureService->exists($filename)) {
            $response = $this->redirect(
                $assets->getUrl('images/default-profile-picture.svg')
            );

            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        }

        $response = new BinaryFileResponse(
            $profilePictureService->getPath($filename)
        );

        $response->headers->set('Content-Type', 'image/webp');
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * Returns the currently authenticated user.
     */
    private function getCurrentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    /**
     * Prevents users from modifying characters they do not own.
     */
    private function denyUnlessOwner(DndCharacter $character): void
    {
        if ($character->getOwner()?->getId() !== $this->getCurrentUser()->getId()) {
            throw $this->createAccessDeniedException(
                'You do not own this character.'
            );
        }
    }
}
