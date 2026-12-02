<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Handles user registration and email confirmation.
 */
final class UserRegistrationService
{
    private const TERMS_VERSION = '1.0';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailVerifier $emailVerifier
    ) {
    }

    /**
     * Registers a new user and sends a verification email.
     */
    public function register(User $user, string $plainPassword): void
    {
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $plainPassword)
        );

        $user->setTermsAcceptedAt(new \DateTimeImmutable());
        $user->setTermsAcceptedVersion(self::TERMS_VERSION);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->emailVerifier->sendEmailConfirmation(
            'app_verify_email',
            $user,
            (new TemplatedEmail())
                ->from(new Address('noreply@foxfireworld.com', "FoxFire's Website"))
                ->to((string) $user->getEmail())
                ->subject('Verify Your Email Address – FoxFire\'s Website')
                ->htmlTemplate('registration/confirmation_email.html.twig')
        );
    }
}
