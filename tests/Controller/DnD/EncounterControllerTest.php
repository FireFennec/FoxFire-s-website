<?php

declare(strict_types=1);

namespace App\Tests\Controller\DnD;

use App\Entity\EncounterCombatant;
use App\Model\EncounterSideEnum;
use Doctrine\ORM\EntityManagerInterface;

final class EncounterControllerTest extends AbstractEncounterTestCase
{
    public function testAnonymousUserCannotAccessTracker(): void
    {
        $this->client->request('GET', '/dnd/encounter');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Access Restricted');
        self::assertSelectorNotExists('[data-encounter-tracker]');
    }

    public function testPlayerCanViewTracker(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $ally = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $enemy = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        $crawler = $this->client->request(
            'GET',
            '/dnd/encounter'
        );

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-encounter-tracker]');

        self::assertCount(
            1,
            $crawler->filter(
                sprintf(
                    '.encounter-combatant[data-combatant-id="%d"]',
                    $ally->getId()
                )
            )
        );

        self::assertCount(
            1,
            $crawler->filter(
                sprintf(
                    '.encounter-combatant[data-combatant-id="%d"]',
                    $enemy->getId()
                )
            )
        );
    }

    public function testPlayerCannotOpenManagementPages(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $entity = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        $urls = [
            '/dnd/encounter/new',
            '/dnd/encounter/' . $entity->getId() . '/edit',
        ];

        foreach ($urls as $url) {
            $this->client->request('GET', $url);

            self::assertResponseStatusCodeSame(403);
        }

        $this->client->request(
            'POST',
            '/dnd/encounter/' . $entity->getId() . '/delete'
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testInvalidCsrfTokenPreventsCombatantDeletion(): void
    {
        $this->login('ROLE_DND_DM');

        $combatant = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        $combatantId = $combatant->getId();

        $this->client->request(
            'POST',
            '/dnd/encounter/' . $combatantId . '/delete',
            [
                '_token' => 'invalid-token',
            ]
        );

        self::assertResponseStatusCodeSame(403);

        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->em->clear();

        $storedCombatant = $this->em->find(
            EncounterCombatant::class,
            $combatantId
        );

        self::assertNotNull($storedCombatant);
        self::assertSame(50, $storedCombatant->getCurrentHp());
    }

    public function testPlayerCannotChangeEnemyHp(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $entity = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        // Players do not have an enemy HP form.
        // The controller checks permissions before CSRF.
        $this->postHp(
            $entity,
            'damage',
            '15',
            'invalid-token'
        );

        self::assertResponseStatusCodeSame(403);

        $this->em->refresh($entity);

        self::assertSame(
            50,
            $entity->getCurrentHp()
        );
    }

    public function testDmCanDamageEnemyAndHpCannotDropBelowZero(): void
    {
        $this->login('ROLE_DND_DM');

        $entity = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        $this->postHp(
            $entity,
            'damage',
            '999'
        );

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertSame(
            0,
            $json['currentHp']
        );
    }

    public function testHealingCannotExceedMaximumHp(): void
    {
        $this->login('ROLE_DND_DM');

        $entity = $this->combatant(
            EncounterSideEnum::ALLY,
            90
        );

        $this->postHp(
            $entity,
            'heal',
            '999'
        );

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertSame(
            100,
            $json['currentHp']
        );
    }

    public function testHpEndpointRejectsInvalidInputsAndCsrf(): void
    {
        $this->login('ROLE_DND_DM');

        $entity = $this->combatant(
            EncounterSideEnum::ALLY
        );

        // Invalid CSRF token must be rejected.
        $this->postHp(
            $entity,
            'damage',
            '10',
            'invalid-token'
        );

        self::assertResponseStatusCodeSame(403);

        $invalidInputs = [
            ['damage', '0'],
            ['damage', '-5'],
            ['damage', 'abc'],
            ['unknown', '10'],
        ];

        foreach ($invalidInputs as [$action, $amount]) {
            $this->postHp(
                $entity,
                $action,
                $amount
            );

            self::assertResponseStatusCodeSame(400);
        }

        $combatant = $this->em
            ->getRepository(EncounterCombatant::class)
            ->find($entity->getId());

        self::assertNotNull($combatant);

        self::assertSame(
            50,
            $combatant->getCurrentHp()
        );
    }

    public function testSynchronizationEndpointsIncludeCombatants(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $ally = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $enemy = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        $this->client->request(
            'GET',
            '/dnd/encounter/hp-status'
        );

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        $ids = array_column(
            $json['combatants'],
            'id'
        );

        self::assertContains(
            $ally->getId(),
            $ids
        );

        self::assertContains(
            $enemy->getId(),
            $ids
        );

        // Symfony may add additional Cache-Control directives.
        self::assertStringContainsString(
            'no-store',
            $this->client->getResponse()
                ->headers
                ->get('Cache-Control', '')
        );

        $this->client->request(
            'GET',
            '/dnd/encounter/combatants-html'
        );

        self::assertResponseIsSuccessful();

        $html = $this->responseJson();

        self::assertStringContainsString(
            $ally->getName(),
            $html['allies']
        );

        self::assertStringContainsString(
            $enemy->getName(),
            $html['enemies']
        );
    }

    /**
     * Submits the combatant edit form as a DM.
     *
     * @param array<string, string> $changes
     */
    private function editCombatant(
        EncounterCombatant $combatant,
        array $changes
    ): EncounterCombatant {
        $combatantId = $combatant->getId();

        $this->client->request(
            'GET',
            '/dnd/encounter/' . $combatantId . '/edit'
        );

        self::assertResponseIsSuccessful();

        $form = $this->client->getCrawler()
            ->selectButton('Save Changes')
            ->form();

        $this->client->submit($form, $changes);

        self::assertResponseRedirects('/dnd/encounter');

        // Re-fetch from the database, not the detached or cached entity.
        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->em->clear();

        $updatedCombatant = $this->em->find(
            EncounterCombatant::class,
            $combatantId
        );

        self::assertNotNull($updatedCombatant);

        return $updatedCombatant;
    }

    public function testDmCanCreateCombatantWithFullHp(): void
    {
        $this->login('ROLE_DND_DM');

        $name = 'New combatant ' . bin2hex(random_bytes(6));

        $this->client->request(
            'GET',
            '/dnd/encounter/new'
        );

        self::assertResponseIsSuccessful();

        $form = $this->client->getCrawler()
            ->selectButton('Add Combatant')
            ->form();

        $this->client->submit($form, [
            'encounter_combatant[name]' => $name,
            'encounter_combatant[side]' => EncounterSideEnum::ENEMY->value,
            'encounter_combatant[maxHp]' => '120',
            'encounter_combatant[armorClass]' => '16',
            'encounter_combatant[initiative]' => '18',
        ]);

        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->em->clear();

        $combatant = $this->em
            ->getRepository(EncounterCombatant::class)
            ->findOneBy(['name' => $name]);

        if ($combatant instanceof EncounterCombatant) {
            $this->remember($combatant);
        }

        self::assertResponseRedirects('/dnd/encounter');
        self::assertNotNull($combatant);

        self::assertSame($name, $combatant->getName());
        self::assertSame(EncounterSideEnum::ENEMY, $combatant->getSide());
        self::assertSame(120, $combatant->getMaxHp());
        self::assertSame(120, $combatant->getCurrentHp());
        self::assertSame(16, $combatant->getArmorClass());
        self::assertSame(18, $combatant->getInitiative());
    }

    public function testDmCanEditCombatantDetails(): void
    {
        $this->login('ROLE_DND_DM');

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY,
            armorClass: 10
        );

        $combatant = $this->editCombatant($combatant, [
            'encounter_combatant[name]' => 'Updated Warrior',
            'encounter_combatant[initiative]' => '25',
            'encounter_combatant[armorClass]' => '18',
            'encounter_combatant[side]' => EncounterSideEnum::ENEMY->value,
        ]);

        self::assertSame(
            'Updated Warrior',
            $combatant->getName()
        );

        self::assertSame(
            25,
            $combatant->getInitiative()
        );

        self::assertSame(
            18,
            $combatant->getArmorClass()
        );

        self::assertSame(
            EncounterSideEnum::ENEMY,
            $combatant->getSide()
        );
    }

    public function testDecreasingMaximumHpAdjustsCurrentHp(): void
    {
        $this->login('ROLE_DND_DM');

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY,
            80,
            100
        );

        $combatant = $this->editCombatant($combatant, [
            'encounter_combatant[maxHp]' => '55',
        ]);

        self::assertSame(55, $combatant->getMaxHp());
        self::assertSame(55, $combatant->getCurrentHp());
    }

    public function testIncreasingMaximumHpDoesNotHealCombatant(): void
    {
        $this->login('ROLE_DND_DM');

        $combatant = $this->combatant(
            EncounterSideEnum::ENEMY,
            40,
            100
        );

        $combatant = $this->editCombatant($combatant, [
            'encounter_combatant[maxHp]' => '150',
        ]);

        self::assertSame(150, $combatant->getMaxHp());
        self::assertSame(40, $combatant->getCurrentHp());
    }

    public function testPlayerCanOnlySeeAllyArmorClass(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $ally = $this->combatant(
            EncounterSideEnum::ALLY,
            armorClass: 16
        );

        $enemy = $this->combatant(
            EncounterSideEnum::ENEMY,
            armorClass: 18
        );

        $crawler = $this->client->request('GET', '/dnd/encounter');

        self::assertResponseIsSuccessful();

        $allyCard = $crawler->filter(
            sprintf(
                '.encounter-combatant[data-combatant-id="%d"]',
                $ally->getId()
            )
        );

        $enemyCard = $crawler->filter(
            sprintf(
                '.encounter-combatant[data-combatant-id="%d"]',
                $enemy->getId()
            )
        );

        self::assertCount(1, $allyCard);
        self::assertCount(1, $enemyCard);

        self::assertCount(1, $allyCard->filter('.encounter-armor-class'));
        self::assertCount(0, $enemyCard->filter('.encounter-armor-class'));

        self::assertStringContainsString(
            '16',
            $allyCard->filter('.encounter-armor-class')->text()
        );

        // Initiative must remain visible for both sides.
        self::assertCount(
            1,
            $allyCard->filter('.encounter-initiative:not(.encounter-armor-class)')
        );

        self::assertCount(
            1,
            $enemyCard->filter('.encounter-initiative:not(.encounter-armor-class)')
        );
    }

    public function testDmCanSeeAllArmorClasses(): void
    {
        $this->login('ROLE_DND_DM');

        $ally = $this->combatant(
            EncounterSideEnum::ALLY,
            armorClass: 16
        );

        $enemy = $this->combatant(
            EncounterSideEnum::ENEMY,
            armorClass: 18
        );

        $crawler = $this->client->request('GET', '/dnd/encounter');

        self::assertResponseIsSuccessful();

        foreach ([$ally, $enemy] as $combatant) {
            $armorClass = $crawler->filter(
                sprintf(
                    '.encounter-combatant[data-combatant-id="%d"] .encounter-armor-class',
                    $combatant->getId()
                )
            );

            self::assertCount(1, $armorClass);

            self::assertStringContainsString(
                (string) $combatant->getArmorClass(),
                $armorClass->text()
            );
        }
    }

    public function testPlayerCannotAccessEnemyArmorClassThroughJson(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $ally = $this->combatant(
            EncounterSideEnum::ALLY,
            initiative: 15,
            armorClass: 16
        );

        $enemy = $this->combatant(
            EncounterSideEnum::ENEMY,
            initiative: 20,
            armorClass: 18
        );

        $this->client->request('GET', '/dnd/encounter/hp-status');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        $combatants = array_column(
            $json['combatants'],
            null,
            'id'
        );

        self::assertArrayHasKey($ally->getId(), $combatants);
        self::assertArrayHasKey($enemy->getId(), $combatants);

        self::assertSame(
            16,
            $combatants[$ally->getId()]['armorClass']
        );

        self::assertNull(
            $combatants[$enemy->getId()]['armorClass']
        );

        // Initiative must remain available for both sides.
        self::assertSame(
            15,
            $combatants[$ally->getId()]['initiative']
        );

        self::assertSame(
            20,
            $combatants[$enemy->getId()]['initiative']
        );
    }

    public function testDmCanAccessAllArmorClassesThroughJson(): void
    {
        $this->login('ROLE_DND_DM');

        $ally = $this->combatant(
            EncounterSideEnum::ALLY,
            armorClass: 16
        );

        $enemy = $this->combatant(
            EncounterSideEnum::ENEMY,
            armorClass: 18
        );

        $this->client->request('GET', '/dnd/encounter/hp-status');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        $combatants = array_column(
            $json['combatants'],
            null,
            'id'
        );

        self::assertArrayHasKey($ally->getId(), $combatants);
        self::assertArrayHasKey($enemy->getId(), $combatants);

        self::assertSame(
            16,
            $combatants[$ally->getId()]['armorClass']
        );

        self::assertSame(
            18,
            $combatants[$enemy->getId()]['armorClass']
        );
    }

    public function testDmCannotCreateCombatantWithInvalidArmorClass(): void
    {
        $this->login('ROLE_DND_DM');

        foreach (['-1', '', 'abc'] as $armorClass) {
            $name = 'Invalid AC ' . bin2hex(random_bytes(6));

            $this->client->request('GET', '/dnd/encounter/new');

            self::assertResponseIsSuccessful();

            $form = $this->client->getCrawler()
                ->selectButton('Add Combatant')
                ->form();

            $this->client->submit($form, [
                'encounter_combatant[name]' => $name,
                'encounter_combatant[side]' => EncounterSideEnum::ENEMY->value,
                'encounter_combatant[maxHp]' => '100',
                'encounter_combatant[armorClass]' => $armorClass,
                'encounter_combatant[initiative]' => '15',
            ]);

            self::assertFalse(
                $this->client->getResponse()->isRedirection()
            );

            $combatant = $this->em
                ->getRepository(EncounterCombatant::class)
                ->findOneBy(['name' => $name]);

            if ($combatant !== null) {
                $this->remember($combatant);
            }

            self::assertNull($combatant);
        }
    }

    public function testDmCanCreateCombatantWithZeroArmorClass(): void
    {
        $this->login('ROLE_DND_DM');

        $name = 'Zero AC ' . bin2hex(random_bytes(6));

        $this->client->request('GET', '/dnd/encounter/new');

        self::assertResponseIsSuccessful();

        $form = $this->client->getCrawler()
            ->selectButton('Add Combatant')
            ->form();

        $this->client->submit($form, [
            'encounter_combatant[name]' => $name,
            'encounter_combatant[side]' => EncounterSideEnum::ENEMY->value,
            'encounter_combatant[maxHp]' => '100',
            'encounter_combatant[armorClass]' => '0',
            'encounter_combatant[initiative]' => '15',
        ]);

        $combatant = $this->em
            ->getRepository(EncounterCombatant::class)
            ->findOneBy(['name' => $name]);

        if ($combatant !== null) {
            $this->remember($combatant);
        }

        self::assertResponseRedirects('/dnd/encounter');
        self::assertNotNull($combatant);
        self::assertSame(0, $combatant->getArmorClass());
    }
}
