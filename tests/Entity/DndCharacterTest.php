<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\DndCharacter;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class DndCharacterTest extends TestCase
{
    public function testNewCharacterHasNoId(): void
    {
        $character = new DndCharacter();

        self::assertNull($character->getId());
    }

    public function testCharacterStoresName(): void
    {
        $character = new DndCharacter();

        $character->setName('Test Warrior');

        self::assertSame(
            'Test Warrior',
            $character->getName()
        );
    }

    public function testCharacterStoresMaximumHp(): void
    {
        $character = new DndCharacter();

        $character->setMaxHp(120);

        self::assertSame(120, $character->getMaxHp());
    }

    public function testCharacterStoresArmorClass(): void
    {
        $character = new DndCharacter();

        $character->setArmorClass(18);

        self::assertSame(18, $character->getArmorClass());
    }

    public function testCharacterStoresOwner(): void
    {
        $owner = new User();

        $character = new DndCharacter();
        $character->setOwner($owner);

        self::assertSame($owner, $character->getOwner());
    }

    public function testAddingCharacterToUserSetsOwnership(): void
    {
        $user = new User();
        $character = new DndCharacter();

        $user->addDndCharacter($character);

        self::assertTrue(
            $user->getDndCharacters()->contains($character)
        );

        self::assertSame($user, $character->getOwner());
    }

    public function testRemovingCharacterFromUserClearsOwnership(): void
    {
        $user = new User();
        $character = new DndCharacter();

        $user->addDndCharacter($character);
        $user->removeDndCharacter($character);

        self::assertFalse(
            $user->getDndCharacters()->contains($character)
        );

        self::assertNull($character->getOwner());
    }

    public function testUserCannotAddSameCharacterTwice(): void
    {
        $user = new User();
        $character = new DndCharacter();

        $user->addDndCharacter($character);
        $user->addDndCharacter($character);

        self::assertCount(1, $user->getDndCharacters());
    }
}
