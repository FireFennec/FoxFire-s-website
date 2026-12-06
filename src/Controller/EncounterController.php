<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\DndCharacter;
use App\Entity\EncounterCombatant;
use App\Entity\EncounterState;
use App\Entity\User;
use App\Form\DnD\EncounterCharacterType;
use App\Form\DnD\EncounterCombatantType;
use App\Model\EncounterSideEnum;
use App\Repository\EncounterCombatantRepository;
use App\Service\EncounterInitiativeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\ProfilePictureService;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/**
 * Handles the D&D encounter tracker page.
 */
#[Route('/dnd/encounter')]
final class EncounterController extends AbstractController
{
    /**
     * Displays the encounter tracker or an access information page.
     */
    #[Route('', name: 'app_dnd_encounter_index', methods: ['GET'])]
    public function index(
        EncounterCombatantRepository $combatantRepository
    ): Response {
        if (!$this->isGranted('ROLE_DND_PLAYER')) {
            return $this->render('dnd/encounter/access_denied.html.twig');
        }

        $allies = $combatantRepository
            ->findBySideOrderedByInitiative(EncounterSideEnum::ALLY);

        $enemies = $combatantRepository
            ->findBySideOrderedByInitiative(EncounterSideEnum::ENEMY);

        return $this->render('dnd/encounter/index.html.twig', [
            'allies' => $allies,
            'enemies' => $enemies,
        ]);
    }

    /**
     * Creates a new encounter combatant.
     */
    #[Route('/new', name: 'app_dnd_encounter_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_DND_DM')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $combatant = new EncounterCombatant();
        $combatant->setSide(EncounterSideEnum::ENEMY);

        $form = $this->createForm(EncounterCombatantType::class, $combatant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($combatant);
            $entityManager->flush();

            return $this->redirectToRoute('app_dnd_encounter_index');
        }

        return $this->render('dnd/encounter/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Adds an owned character profile to the encounter.
     */
    #[Route('/add-character', name: 'app_dnd_encounter_add_character', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_DND_PLAYER')]
    public function addCharacter(
        Request $request,
        EntityManagerInterface $entityManager,
        EncounterCombatantRepository $combatantRepository
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $characters = $entityManager
            ->getRepository(DndCharacter::class)
            ->findBy(
                ['owner' => $user],
                ['name' => 'ASC']
            );

        $usedCharacterIds = [];

        foreach ($combatantRepository->findAll() as $combatant) {
            $characterId = $combatant->getCharacter()?->getId();

            if ($characterId !== null) {
                $usedCharacterIds[$characterId] = true;
            }
        }

        $availableCharacters = array_values(array_filter(
            $characters,
            static fn (DndCharacter $character): bool =>
            !isset($usedCharacterIds[$character->getId()])
        ));

        $form = $this->createForm(
            EncounterCharacterType::class,
            null,
            [
                'characters' => $availableCharacters,
            ]
        );

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $character = $data['character'];
            $initiative = $data['initiative'];

            // Verify character ownership on the server.
            if (
                !$character instanceof DndCharacter
                || $character->getOwner()?->getId() !== $user->getId()
            ) {
                throw $this->createAccessDeniedException(
                    'You can only add your own characters.'
                );
            }

            // Prevent adding a character that is already in the encounter.
            $existingCombatant = $combatantRepository->findOneBy([
                'character' => $character,
            ]);

            if ($existingCombatant !== null) {
                $form->get('character')->addError(
                    new FormError(
                        'This character is already in the encounter.'
                    )
                );
            } else {
                $combatant = (new EncounterCombatant())
                    ->setCharacter($character)
                    ->setName($character->getName())
                    ->setSide(EncounterSideEnum::ALLY)
                    ->setMaxHp($character->getMaxHp())
                    ->setArmorClass($character->getArmorClass())
                    ->setInitiative($initiative);

                $combatant->restoreFullHp();

                try {
                    $entityManager->persist($combatant);
                    $entityManager->flush();
                } catch (UniqueConstraintViolationException) {
                    $this->addFlash(
                        'error',
                        'This character is already in the encounter.'
                    );

                    return $this->redirectToRoute(
                        'app_dnd_encounter_add_character'
                    );
                }

                return $this->redirectToRoute('app_dnd_encounter_index');
            }
        }

        return $this->render('dnd/encounter/add_character.html.twig', [
            'form' => $form->createView(),
            'hasAvailableCharacters' => $availableCharacters !== [],
        ]);
    }

    /**
     * Edits an existing encounter combatant.
     */
    #[Route('/{id<\d+>}/edit', name: 'app_dnd_encounter_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_DND_DM')]
    public function edit(
        EncounterCombatant $combatant,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(EncounterCombatantType::class, $combatant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_dnd_encounter_index');
        }

        return $this->render('dnd/encounter/edit.html.twig', [
            'form' => $form->createView(),
            'combatant' => $combatant,
        ]);
    }

    /**
     * Displays the profile picture of a linked character's owner.
     */
    #[Route('/{id<\d+>}/image', name: 'app_dnd_encounter_image', methods: ['GET'])]
    #[IsGranted('ROLE_DND_PLAYER')]
    public function image(
        EncounterCombatant $combatant,
        ProfilePictureService $profilePictureService,
        Packages $assets
    ): Response {
        $character = $combatant->getCharacter();

        if ($character === null) {
            $response = $this->redirect(
                $assets->getUrl('images/icons/d20.svg')
            );

            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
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
     * Returns the current combatant and initiative state for live synchronization.
     */
    #[Route('/hp-status', name: 'app_dnd_encounter_hp_status', methods: ['GET'])]
    #[IsGranted('ROLE_DND_PLAYER')]
    public function hpStatus(
        EncounterCombatantRepository $combatantRepository,
        EncounterInitiativeService $initiativeService
    ): JsonResponse {
        $combatants = $combatantRepository->findAllOrderedByInitiative();

        $state = $initiativeService->getState();

        $isDm = $this->isGranted('ROLE_DND_DM');

        $response = $this->json([
            'combatants' => array_map(
                fn (EncounterCombatant $combatant): array => [
                    'id' => $combatant->getId(),
                    'name' => $combatant->getName(),
                    'side' => $combatant->getSide()->value,
                    'initiative' => $combatant->getInitiative(),
                    'currentHp' => $combatant->getCurrentHp(),
                    'maxHp' => $combatant->getMaxHp(),
                    'armorClass' => (
                        $isDm
                        || $combatant->getSide() === EncounterSideEnum::ALLY
                    ) ? $combatant->getArmorClass() : null,
                    'canModifyHp' => $this->canModifyHp($combatant),
                    'characterId' => $combatant->getCharacter()?->getId(),
                ],
                $combatants
            ),
            'activeCombatantId' => $state->getActiveCombatant()?->getId(),
            'roundNumber' => $state->getRoundNumber(),
        ]);

        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /**
     * Returns rendered combatant lists for automatic synchronization.
     */
    #[Route('/combatants-html', name: 'app_dnd_encounter_combatants_html', methods: ['GET'])]
    #[IsGranted('ROLE_DND_PLAYER')]
    public function combatantsHtml(
        EncounterCombatantRepository $combatantRepository
    ): JsonResponse {
        $allies = $combatantRepository
            ->findBySideOrderedByInitiative(EncounterSideEnum::ALLY);

        $enemies = $combatantRepository
            ->findBySideOrderedByInitiative(EncounterSideEnum::ENEMY);

        return $this->json([
            'allies' => $this->renderView(
                'dnd/encounter/_combatant_list.html.twig',
                [
                    'combatants' => $allies,
                    'emptyMessage' => 'No allies added yet.',
                ]
            ),
            'enemies' => $this->renderView(
                'dnd/encounter/_combatant_list.html.twig',
                [
                    'combatants' => $enemies,
                    'emptyMessage' => 'No enemies added yet.',
                ]
            ),
        ], headers: [
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Applies damage or healing to a combatant.
     */
    #[Route('/{id<\d+>}/hp', name: 'app_dnd_encounter_hp', methods: ['POST'])]
    #[IsGranted('ROLE_DND_PLAYER')]
    public function updateHp(
        EncounterCombatant $combatant,
        Request $request,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        // Players can only modify their own characters.
        // DMs can modify every combatant.
        if (!$this->canModifyHp($combatant)) {
            return $this->json(
                ['error' => 'You can only modify your own character HP.'],
                Response::HTTP_FORBIDDEN
            );
        }

        // Protect the endpoint against CSRF attacks.
        if (!$this->isCsrfTokenValid(
            'encounter_hp_' . $combatant->getId(),
            (string) $request->request->get('_token', '')
        )) {
            return $this->json(
                ['error' => 'Invalid CSRF token.'],
                Response::HTTP_FORBIDDEN
            );
        }

        $amount = filter_var(
            $request->request->get('amount'),
            FILTER_VALIDATE_INT
        );

        $action = $request->request->get('action');

        if ($amount === false || $amount <= 0) {
            return $this->json(
                ['error' => 'Amount must be a positive integer.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        if (!in_array($action, ['damage', 'heal'], true)) {
            return $this->json(
                ['error' => 'Invalid HP action.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        if ($action === 'damage') {
            $combatant->takeDamage($amount);
        } else {
            $combatant->heal($amount);
        }

        $entityManager->flush();

        return $this->json([
            'success' => true,
            'currentHp' => $combatant->getCurrentHp(),
            'maxHp' => $combatant->getMaxHp(),
        ]);
    }

    /**
     * Deletes an existing encounter combatant.
     */
    #[Route('/{id<\d+>}/delete', name: 'app_dnd_encounter_delete', methods: ['POST'])]
    #[IsGranted('ROLE_DND_DM')]
    public function delete(
        EncounterCombatant $combatant,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'encounter_delete_' . $combatant->getId(),
            (string) $request->request->get('_token', '')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $entityManager->remove($combatant);
        $entityManager->flush();

        return $this->redirectToRoute('app_dnd_encounter_index');
    }

    /**
     * Advances the encounter to the next combatant.
     */
    #[Route('/next-turn', name: 'app_dnd_encounter_next_turn', methods: ['POST'])]
    #[IsGranted('ROLE_DND_DM')]
    public function nextTurn(
        Request $request,
        EncounterInitiativeService $initiativeService
    ): JsonResponse {
        if (!$this->isCsrfTokenValid(
            'encounter_next_turn',
            (string) $request->request->get('_token', '')
        )) {
            return $this->json(
                ['error' => 'Invalid CSRF token.'],
                Response::HTTP_FORBIDDEN
            );
        }

        return $this->createInitiativeResponse(
            $initiativeService->nextTurn()
        );
    }

    /**
     * Resets the encounter to its initial round and turn state.
     */
    #[Route('/reset', name: 'app_dnd_encounter_reset', methods: ['POST'])]
    #[IsGranted('ROLE_DND_DM')]
    public function reset(
        Request $request,
        EncounterInitiativeService $initiativeService
    ): JsonResponse {
        if (!$this->isCsrfTokenValid(
            'encounter_reset',
            (string) $request->request->get('_token', '')
        )) {
            return $this->json(
                ['error' => 'Invalid CSRF token.'],
                Response::HTTP_FORBIDDEN
            );
        }

        return $this->createInitiativeResponse(
            $initiativeService->reset()
        );
    }

    /**
     * Determines whether the current user can modify combatant HP.
     */
    private function canModifyHp(
        EncounterCombatant $combatant
    ): bool {
        if ($this->isGranted('ROLE_DND_DM')) {
            return true;
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            return false;
        }

        $owner = $combatant->getCharacter()?->getOwner();

        return $owner !== null
            && $owner->getId() === $user->getId();
    }

    /**
     * Creates a JSON response containing the current initiative state.
     */
    private function createInitiativeResponse(
        EncounterState $state
    ): JsonResponse {
        return $this->json([
            'success' => true,
            'activeCombatantId' => $state->getActiveCombatant()?->getId(),
            'roundNumber' => $state->getRoundNumber(),
        ]);
    }
}
