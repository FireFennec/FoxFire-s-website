<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\Role;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DashboardControllerTest extends WebTestCase
{
    public function testSuperAdminCanAccessActivity(): void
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

        $client->loginUser($user);
        $client->request('GET', '/admin/activity');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Today');
        self::assertSelectorTextContains('body', 'Last 7 Days');
        self::assertSelectorTextContains('body', 'Last 30 Days');
        self::assertSelectorTextContains('body', 'All Time');
        self::assertSelectorExists('.activity-chart');
    }

    public function testRegularUserCannotAccessActivity(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('user_' . $suffix)
            ->setEmail('user_' . $suffix . '@example.test')
            ->setPassword('test-password-hash');

        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);
        $client->request('GET', '/admin/activity');

        self::assertResponseStatusCodeSame(403);
    }
}
