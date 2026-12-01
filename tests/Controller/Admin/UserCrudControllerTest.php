<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Controller\Admin\UserCrudController;
use App\Entity\Role;
use App\Entity\User;
use App\Service\SuperAdminProtection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use App\Service\ProfilePictureService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class UserCrudControllerTest extends WebTestCase
{
    public function testGuestCannotAccessAdmin(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
    }

    public function testRegularUserCannotAccessAdmin(): void
    {
        $client = static::createClient();

        $user = (new User())
            ->setUsername('test_' . bin2hex(random_bytes(6)))
            ->setEmail('test_' . bin2hex(random_bytes(6)) . '@example.test')
            ->setPassword('test-password-hash');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);
        $client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testSuperAdminCanAccessAdmin(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $role = $entityManager->getRepository(Role::class)
            ->findOneBy(['name' => 'ROLE_SUPER_ADMIN']);

        self::assertNotNull($role);

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('test_' . $suffix)
            ->setEmail('test_' . $suffix . '@example.test')
            ->setPassword('test-password-hash');

        $user->addAssignedRole($role);

        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);
        $client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
    }

    public function testCannotRemoveLastSuperAdminThroughEasyAdmin(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $role = $entityManager->getRepository(Role::class)
            ->findOneBy(['name' => 'ROLE_SUPER_ADMIN']);

        self::assertNotNull($role);

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('admin_' . $suffix)
            ->setEmail('admin_' . $suffix . '@example.test')
            ->setPassword('test-password-hash');

        $user->addAssignedRole($role);

        $entityManager->persist($user);
        $entityManager->flush();

        $userId = $user->getId();

        $client->loginUser($user);

        $crawler = $client->request(
            'GET',
            '/admin/user/' . $userId . '/edit'
        );

        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save changes')->form();

        $rolesField = $form['User[assignedRoles]'];

        self::assertInstanceOf(ChoiceFormField::class, $rolesField);

        $rolesField->setValue([]);

        $client->submit($form);

        self::assertResponseStatusCodeSame(403);

        $assignedRoleCount = (int) $entityManager->getConnection()
            ->fetchOne(
                'SELECT COUNT(*)
                 FROM user_role ur
                 INNER JOIN role r ON r.id = ur.role_id
                 WHERE ur.user_id = :userId
                 AND r.name = :role',
                [
                    'userId' => $userId,
                    'role' => 'ROLE_SUPER_ADMIN',
                ]
            );

        self::assertSame(1, $assignedRoleCount);
    }

    public function testCanRemoveSuperAdminWhenAnotherExistsThroughEasyAdmin(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $role = $entityManager->getRepository(Role::class)
            ->findOneBy(['name' => 'ROLE_SUPER_ADMIN']);

        self::assertNotNull($role);

        $users = [];

        for ($i = 0; $i < 2; $i++) {
            $suffix = bin2hex(random_bytes(6));

            $user = (new User())
                ->setUsername('admin_' . $suffix)
                ->setEmail('admin_' . $suffix . '@example.test')
                ->setPassword('test-password-hash');

            $user->addAssignedRole($role);

            $entityManager->persist($user);
            $users[] = $user;
        }

        $entityManager->flush();

        $client->loginUser($users[0]);

        $crawler = $client->request(
            'GET',
            '/admin/user/' . $users[1]->getId() . '/edit'
        );

        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save changes')->form();

        $rolesField = $form['User[assignedRoles]'];

        self::assertInstanceOf(ChoiceFormField::class, $rolesField);

        $rolesField->setValue([]);

        $client->submit($form);

        self::assertResponseRedirects();

        $connection = $entityManager->getConnection();

        $remainingSuperAdmins = (int) $connection->fetchOne(
            'SELECT COUNT(DISTINCT ur.user_id)
             FROM user_role ur
             INNER JOIN role r ON r.id = ur.role_id
             WHERE r.name = :role',
            ['role' => 'ROLE_SUPER_ADMIN']
        );

        self::assertSame(1, $remainingSuperAdmins);

        $removedRoleCount = (int) $connection->fetchOne(
            'SELECT COUNT(*)
             FROM user_role ur
             INNER JOIN role r ON r.id = ur.role_id
             WHERE ur.user_id = :userId
             AND r.name = :role',
            [
                'userId' => $users[1]->getId(),
                'role' => 'ROLE_SUPER_ADMIN',
            ]
        );

        self::assertSame(0, $removedRoleCount);
    }

    public function testCanDeleteRegularUser(): void
    {
        self::bootKernel();

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('user_' . $suffix)
            ->setEmail('user_' . $suffix . '@example.test')
            ->setPassword('test-password-hash');

        $entityManager->persist($user);
        $entityManager->flush();

        $userId = $user->getId();

        $controller = new UserCrudController(
            $container->get(SuperAdminProtection::class),
            $container->get(ProfilePictureService::class),
            $container->get(LoggerInterface::class)
        );

        $controller->deleteEntity($entityManager, $user);

        self::assertNull(
            $entityManager->getRepository(User::class)->find($userId)
        );
    }

    public function testCannotDeleteLastSuperAdmin(): void
    {
        self::bootKernel();

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $role = $entityManager->getRepository(Role::class)
            ->findOneBy(['name' => 'ROLE_SUPER_ADMIN']);

        self::assertNotNull($role);

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('admin_' . $suffix)
            ->setEmail('admin_' . $suffix . '@example.test')
            ->setPassword('test-password-hash');

        $user->addAssignedRole($role);

        $entityManager->persist($user);
        $entityManager->flush();

        $controller = new UserCrudController(
            $container->get(SuperAdminProtection::class),
            $container->get(ProfilePictureService::class),
            $container->get(LoggerInterface::class)
        );

        $this->expectException(
            AccessDeniedHttpException::class
        );

        $controller->deleteEntity($entityManager, $user);
    }

    public function testCanDeleteSuperAdminWhenAnotherExists(): void
    {
        self::bootKernel();

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $role = $entityManager->getRepository(Role::class)
            ->findOneBy(['name' => 'ROLE_SUPER_ADMIN']);

        self::assertNotNull($role);

        $users = [];

        for ($i = 0; $i < 2; $i++) {
            $suffix = bin2hex(random_bytes(6));

            $user = (new User())
                ->setUsername('admin_' . $suffix)
                ->setEmail('admin_' . $suffix . '@example.test')
                ->setPassword('test-password-hash');

            $user->addAssignedRole($role);
            $entityManager->persist($user);

            $users[] = $user;
        }

        $entityManager->flush();

        $deletedUserId = $users[1]->getId();

        $controller = new UserCrudController(
            $container->get(SuperAdminProtection::class),
            $container->get(ProfilePictureService::class),
            $container->get(LoggerInterface::class)
        );

        $controller->deleteEntity($entityManager, $users[1]);

        self::assertNull(
            $entityManager->getRepository(User::class)->find($deletedUserId)
        );

        self::assertNotNull(
            $entityManager->getRepository(User::class)->find($users[0]->getId())
        );
    }

    public function testDeletingUserRemovesProfilePicture(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $entityManager = $container->get(
            EntityManagerInterface::class
        );

        $profilePictureService = $container->get(
            ProfilePictureService::class
        );

        $suffix = bin2hex(random_bytes(6));

        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'profile_picture_' . $suffix . '.png';

        $filename = null;

        try {
            // Create a temporary profile picture.
            $image = imagecreatetruecolor(400, 400);

            self::assertNotFalse($image);

            self::assertTrue(imagepng($image, $path));

            $file = new UploadedFile(
                $path,
                basename($path),
                'image/png',
                null,
                true
            );

            $filename = $profilePictureService->upload($file);

            // Create a user with the uploaded profile picture.
            $user = (new User())
                ->setUsername('user_' . $suffix)
                ->setEmail('user_' . $suffix . '@example.test')
                ->setPassword('test-password-hash')
                ->setProfilePicture($filename);

            $entityManager->persist($user);
            $entityManager->flush();

            $userId = $user->getId();

            self::assertTrue(
                $profilePictureService->exists($filename)
            );

            $controller = new UserCrudController(
                $container->get(SuperAdminProtection::class),
                $profilePictureService,
                $container->get(LoggerInterface::class)
            );

            // Delete the user.
            $controller->deleteEntity($entityManager, $user);

            $entityManager->clear();

            // Verify that the user was removed from the database.
            self::assertNull(
                $entityManager
                    ->getRepository(User::class)
                    ->find($userId)
            );

            // Verify that the profile picture was removed.
            self::assertFalse(
                $profilePictureService->exists($filename)
            );
        } finally {
            // Clean up files even if the test fails.
            $profilePictureService->remove($filename);

            (new Filesystem())->remove($path);
        }
    }
}
