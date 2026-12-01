<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Manages user profile pictures and synchronizes
 * database changes with the file storage.
 */
class UserProfilePictureManager
{
    public function __construct(
        private readonly ProfilePictureService $profilePictureService,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Uploads or replaces the user's profile picture.
     */
    public function update(User $user, UploadedFile $file): void
    {
        $oldFilename = $user->getProfilePicture();
        $newFilename = null;

        try {
            $newFilename = $this->profilePictureService->upload($file);

            $user->setProfilePicture($newFilename);

            $this->entityManager->flush();
        } catch (\Exception $exception) {
            $user->setProfilePicture($oldFilename);

            if ($newFilename !== null) {
                try {
                    $this->profilePictureService->remove($newFilename);
                } catch (\Exception $cleanupException) {
                    $this->logger->error(
                        'Unable to clean up the new profile picture.',
                        ['exception' => $cleanupException]
                    );
                }
            }

            $this->logger->error(
                'Unable to update the profile picture.',
                ['exception' => $exception]
            );

            throw $exception;
        }

        $this->removeFileSafely($oldFilename);
    }

    /**
     * Removes the user's profile picture.
     */
    public function remove(User $user): bool
    {
        $filename = $user->getProfilePicture();

        if ($filename === null) {
            return false;
        }

        $user->setProfilePicture(null);

        $this->entityManager->flush();

        $this->removeFileSafely($filename);

        return true;
    }

    /**
     * Removes an obsolete profile picture without
     * interrupting a successful account update.
     */
    private function removeFileSafely(?string $filename): void
    {
        try {
            $this->profilePictureService->remove($filename);
        } catch (\Exception $exception) {
            $this->logger->warning(
                'Unable to remove the profile picture file.',
                ['exception' => $exception]
            );
        }
    }
}
