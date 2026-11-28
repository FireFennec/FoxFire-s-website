<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UserRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private UserRepository $repository;

    private ?int $createdUserId = null;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->repository = static::getContainer()->get(
            UserRepository::class
        );
    }

    protected function tearDown(): void
    {
        // Remove only the user created by this test.
        if (
            isset($this->em)
            && $this->em->isOpen()
            && $this->createdUserId !== null
        ) {
            $this->em->clear();

            $user = $this->em->find(
                User::class,
                $this->createdUserId
            );

            if ($user !== null) {
                $this->em->remove($user);
                $this->em->flush();
            }
        }

        parent::tearDown();
    }

    public function testUpgradePasswordPersistsNewHash(): void
    {
        $suffix = bin2hex(random_bytes(6));

        $oldHash = 'original-password-hash';
        $newHash = 'upgraded-password-hash';

        $user = (new User())
            ->setUsername('test_' . $suffix)
            ->setEmail('test_' . $suffix . '@example.test')
            ->setPassword($oldHash);

        $this->em->persist($user);
        $this->em->flush();

        $this->createdUserId = $user->getId();

        // Upgrade the user's password hash.
        $this->repository->upgradePassword(
            $user,
            $newHash
        );

        // Reload the user directly from the database.
        $this->em->clear();

        $updatedUser = $this->repository->find(
            $this->createdUserId
        );

        self::assertInstanceOf(User::class, $updatedUser);

        self::assertSame(
            $newHash,
            $updatedUser->getPassword()
        );

        self::assertNotSame(
            $oldHash,
            $updatedUser->getPassword()
        );
    }
}
