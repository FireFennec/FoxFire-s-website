<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\Account\ChangePasswordType;
use App\Form\Account\ProfilePictureType;
use App\Service\ProfilePictureService;
use App\Service\UserProfilePictureManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Handles the authenticated user's account pages.
 */
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    /**
     * Displays the currently authenticated user's account information.
     */
    #[Route('/account', name: 'app_account', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('account/index.html.twig');
    }

    /**
     * Allows the authenticated user to securely change their password.
     */
    #[Route('/account/change-password', name: 'app_account_change_password', methods: ['GET', 'POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        $user = $this->getAuthenticatedUser();

        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        $passwordError = null;
        $newPasswordError = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $currentPassword = $form->get('currentPassword')->getData();
            $newPassword = $form->get('newPassword')->getData();

            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $passwordError = 'The current password is incorrect.';
            } elseif ($passwordHasher->isPasswordValid($user, $newPassword)) {
                $newPasswordError = 'The new password must be different from the current password.';
            } else {
                $user->setPassword(
                    $passwordHasher->hashPassword($user, $newPassword)
                );

                $entityManager->flush();

                $this->addFlash(
                    'success',
                    'Your password has been changed successfully.'
                );

                return $this->redirectToRoute('app_account');
            }
        }

        return $this->render('account/changePassword.html.twig', [
            'form' => $form->createView(),
            'passwordError' => $passwordError,
            'newPasswordError' => $newPasswordError,
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    /**
     * Allows the authenticated user to upload or replace their profile picture.
     */
    #[Route('/account/profile-picture', name: 'app_account_profile_picture', methods: ['GET', 'POST'])]
    public function changeProfilePicture(
        Request $request,
        UserProfilePictureManager $profilePictureManager
    ): Response {
        $user = $this->getAuthenticatedUser();

        $form = $this->createForm(ProfilePictureType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('profilePicture')->getData();

            if ($file instanceof UploadedFile) {
                try {
                    $profilePictureManager->update($user, $file);

                    $this->addFlash(
                        'success',
                        'Your profile picture has been updated successfully.'
                    );

                    return $this->redirectToRoute('app_account');
                } catch (\Exception $exception) {
                    $form->addError(new FormError(
                        'Unable to save the profile picture. Please try again.'
                    ));
                }
            }
        }

        return $this->render('account/profilePicture.html.twig', [
            'form' => $form->createView(),
        ], new Response(
            status: $form->isSubmitted()
                ? Response::HTTP_UNPROCESSABLE_ENTITY
                : Response::HTTP_OK
        ));
    }

    /**
     * Displays the authenticated user's profile picture.
     */
    #[Route('/account/profile-picture/image', name: 'app_account_profile_picture_image', methods: ['GET'])]
    public function profilePictureImage(
        ProfilePictureService $profilePictureService,
        Packages $assets
    ): Response {
        $user = $this->getUser();

        $user = $this->getAuthenticatedUser();

        $filename = $user->getProfilePicture();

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
     * Allows the authenticated user to remove their profile picture.
     */
    #[Route('/account/profile-picture/remove', name: 'app_account_profile_picture_remove', methods: ['POST'])]
    public function removeProfilePicture(
        Request $request,
        UserProfilePictureManager $profilePictureManager
    ): Response {
        $user = $this->getAuthenticatedUser();

        if (!$this->isCsrfTokenValid(
            'profile_picture_remove',
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($profilePictureManager->remove($user)) {
            $this->addFlash(
                'success',
                'Your profile picture has been removed successfully.'
            );
        }

        return $this->redirectToRoute('app_account');
    }

    /**
     * Returns the authenticated user or denies access.
     */
    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
