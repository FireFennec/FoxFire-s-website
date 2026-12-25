<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\ShoppingListItem;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ShoppingListItemTest extends KernelTestCase
{
    public function testNewItemHasCorrectDefaultValues(): void
    {
        $item = new ShoppingListItem();

        self::assertNull($item->getId());
        self::assertNull($item->getCreatedAt());
        self::assertFalse($item->isPurchased());
    }

    public function testPurchasedStatusCanBeToggled(): void
    {
        $item = new ShoppingListItem();

        $item->togglePurchased();

        self::assertTrue($item->isPurchased());

        $item->togglePurchased();

        self::assertFalse($item->isPurchased());
    }

    public function testCreationTimestampIsInitializedOnPersist(): void
    {
        self::bootKernel();

        $em = self::getContainer()->get(
            EntityManagerInterface::class
        );

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('tester_' . $suffix)
            ->setEmail('tester_' . $suffix . '@example.test')
            ->setPassword('unused-test-password')
            ->setIsVerified(true);

        $em->persist($user);

        $item = (new ShoppingListItem())
            ->setName('Test product')
            ->setUser($user);

        self::assertNull($item->getCreatedAt());

        $em->persist($item);

        $createdAt = $item->getCreatedAt();

        self::assertInstanceOf(
            \DateTimeImmutable::class,
            $createdAt
        );

        $em->flush();

        $itemId = $item->getId();

        $item->togglePurchased();

        $em->flush();

        self::assertSame($createdAt, $item->getCreatedAt());

        $em->clear();

        $storedItem = $em->find(
            ShoppingListItem::class,
            $itemId
        );

        self::assertNotNull($storedItem);
        self::assertTrue($storedItem->isPurchased());
        self::assertNotNull($storedItem->getCreatedAt());

        self::assertSame(
            $createdAt->format('Y-m-d H:i:s'),
            $storedItem->getCreatedAt()->format('Y-m-d H:i:s')
        );
    }
}
