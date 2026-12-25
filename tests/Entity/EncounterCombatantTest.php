<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\EncounterCombatant;
use App\Model\EncounterSideEnum;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EncounterCombatantTest extends KernelTestCase
{
    public function testCurrentHpIsInitiallyNull(): void
    {
        $combatant = new EncounterCombatant();

        self::assertNull($combatant->getCurrentHp());
    }

    #[DataProvider('provideCurrentHpCases')]
    public function testCurrentHpInitialization(
        ?int $currentHp,
        int $expectedHp
    ): void {
        $combatant = (new EncounterCombatant())
            ->setMaxHp(100);

        if ($currentHp !== null) {
            $combatant->setCurrentHp($currentHp);
        }

        $combatant->initializeCurrentHp();

        self::assertSame(
            $expectedHp,
            $combatant->getCurrentHp()
        );
    }

    public static function provideCurrentHpCases(): iterable
    {
        yield 'Uninitialized HP' => [null, 100];
        yield 'Damaged combatant' => [50, 50];
        yield 'Defeated combatant' => [0, 0];
        yield 'Full HP combatant' => [100, 100];
    }

    public function testCurrentHpIsAutomaticallyInitializedOnPersist(): void
    {
        self::bootKernel();

        $em = self::getContainer()->get(
            EntityManagerInterface::class
        );

        $combatant = (new EncounterCombatant())
            ->setName('Test combatant')
            ->setSide(EncounterSideEnum::ENEMY)
            ->setMaxHp(100)
            ->setArmorClass(15)
            ->setInitiative(12);

        self::assertNull($combatant->getCurrentHp());

        $em->persist($combatant);

        self::assertSame(100, $combatant->getCurrentHp());

        $em->flush();

        $combatantId = $combatant->getId();

        $combatant->takeDamage(40);

        $em->flush();
        $em->clear();

        $storedCombatant = $em->find(
            EncounterCombatant::class,
            $combatantId
        );

        self::assertNotNull($storedCombatant);
        self::assertSame(60, $storedCombatant->getCurrentHp());
        self::assertSame(100, $storedCombatant->getMaxHp());
    }
}
