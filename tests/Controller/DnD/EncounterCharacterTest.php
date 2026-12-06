<?php

declare(strict_types=1);

namespace App\Tests\Controller\DnD;

use App\Entity\EncounterCombatant;
use App\Model\EncounterSideEnum;
use Doctrine\ORM\EntityManagerInterface;

final class EncounterCharacterTest extends AbstractEncounterTestCase
{
    public function testPlayerCanDamageOwnCharacter(): void
    {
        $user = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($user);

        $entity = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $entity->setCharacter($character);

        $this->em->flush();

        $this->postHp(
            $entity,
            'damage',
            '15'
        );

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertSame(
            35,
            $json['currentHp']
        );
    }

    public function testPlayerCanAddOwnCharacterToEncounter(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character(
            $player,
            maxHp: 120,
            armorClass: 18
        );

        $characterId = $character->getId();
        $characterName = $character->getName();

        $crawler = $this->client->request(
            'GET',
            '/dnd/encounter/add-character'
        );

        self::assertResponseIsSuccessful();

        $form = $crawler
            ->selectButton('Add Character')
            ->form();

        $this->client->submit($form, [
            'encounter_character[character]' => (string) $characterId,
            'encounter_character[initiative]' => '21',
        ]);

        $this->em->clear();

        $combatant = $this->em
            ->getRepository(EncounterCombatant::class)
            ->findOneBy(['character' => $characterId]);

        if ($combatant !== null) {
            $this->remember($combatant);
        }

        self::assertResponseRedirects('/dnd/encounter');
        self::assertNotNull($combatant);

        self::assertSame($characterName, $combatant->getName());
        self::assertSame(120, $combatant->getMaxHp());
        self::assertSame(120, $combatant->getCurrentHp());
        self::assertSame(18, $combatant->getArmorClass());
        self::assertSame(21, $combatant->getInitiative());
        self::assertSame(EncounterSideEnum::ALLY, $combatant->getSide());

        self::assertSame(
            $characterId,
            $combatant->getCharacter()?->getId()
        );
    }

    public function testPlayerCannotAddAnotherPlayersCharacter(): void
    {
        $otherPlayer = $this->login('ROLE_DND_PLAYER');
        $otherCharacter = $this->character($otherPlayer);

        $player = $this->login('ROLE_DND_PLAYER');
        $ownCharacter = $this->character($player);

        $otherCharacterId = $otherCharacter->getId();

        $crawler = $this->client->request(
            'GET',
            '/dnd/encounter/add-character'
        );

        self::assertResponseIsSuccessful();

        $select = $crawler->filter(
            'select[name="encounter_character[character]"]'
        );

        self::assertCount(1, $select);

        $availableIds = $select
            ->filter('option')
            ->each(
                static fn ($option): ?string => $option->attr('value')
            );

        self::assertContains(
            (string) $ownCharacter->getId(),
            $availableIds
        );

        self::assertNotContains(
            (string) $otherCharacterId,
            $availableIds
        );

        $form = $crawler
            ->selectButton('Add Character')
            ->form();

        // Bypass browser-side choice validation.
        $form->disableValidation();

        $this->client->submit($form, [
            'encounter_character[character]' => (string) $otherCharacterId,
            'encounter_character[initiative]' => '15',
        ]);

        $this->em->clear();

        $combatant = $this->em
            ->getRepository(EncounterCombatant::class)
            ->findOneBy(['character' => $otherCharacterId]);

        if ($combatant !== null) {
            $this->remember($combatant);
        }

        self::assertFalse(
            $this->client->getResponse()->isRedirection()
        );

        self::assertNull($combatant);
    }

    public function testPlayerCannotAddSameCharacterTwice(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        // Keep another character available so the form remains visible.
        $this->character($player);

        $characterId = $character->getId();

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $crawler = $this->client->request(
            'GET',
            '/dnd/encounter/add-character'
        );

        self::assertResponseIsSuccessful();

        $availableIds = $crawler
            ->filter('select[name="encounter_character[character]"] option')
            ->each(
                static fn ($option): ?string => $option->attr('value')
            );

        self::assertNotContains(
            (string) $characterId,
            $availableIds
        );

        $form = $crawler
            ->selectButton('Add Character')
            ->form();

        $form->disableValidation();

        $this->client->submit($form, [
            'encounter_character[character]' => (string) $characterId,
            'encounter_character[initiative]' => '20',
        ]);

        $this->em->clear();

        $combatants = $this->em
            ->getRepository(EncounterCombatant::class)
            ->findBy(['character' => $characterId]);

        foreach ($combatants as $storedCombatant) {
            if ($storedCombatant->getId() !== $combatant->getId()) {
                $this->remember($storedCombatant);
            }
        }

        self::assertFalse(
            $this->client->getResponse()->isRedirection()
        );

        self::assertCount(1, $combatants);
    }

    public function testPlayerCanHealOwnCharacter(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY,
            hp: 50
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $this->postHp($combatant, 'heal', '20');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertSame(70, $json['currentHp']);

        $combatantId = $combatant->getId();
        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );
        $this->em->clear();

        $combatant = $this->em->find(
            EncounterCombatant::class,
            $combatantId
        );

        self::assertNotNull($combatant);

        self::assertSame(70, $combatant->getCurrentHp());
    }

    public function testPlayerCannotModifyAnotherPlayersCharacterHp(): void
    {
        $owner = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $this->login('ROLE_DND_PLAYER');

        $crawler = $this->client->request(
            'GET',
            '/dnd/encounter'
        );

        self::assertResponseIsSuccessful();

        $card = $crawler->filter(
            sprintf(
                '.encounter-combatant[data-combatant-id="%d"]',
                $combatant->getId()
            )
        );

        self::assertCount(1, $card);
        self::assertCount(0, $card->filter('.encounter-hp-form'));

        foreach (['damage', 'heal'] as $action) {
            $this->postHp(
                $combatant,
                $action,
                '15',
                'invalid-token'
            );

            self::assertResponseStatusCodeSame(403);

            self::assertSame(
                'You can only modify your own character HP.',
                $this->responseJson()['error']
            );

            $combatantId = $combatant->getId();
            $this->em = static::getContainer()->get(
                EntityManagerInterface::class
            );
            $this->em->clear();

            $combatant = $this->em->find(
                EncounterCombatant::class,
                $combatantId
            );

            self::assertNotNull($combatant);

            self::assertSame(50, $combatant->getCurrentHp());
        }
    }

    public function testPlayerCannotModifyUnlinkedAllyHp(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        self::assertNull($combatant->getCharacter());

        foreach (['damage', 'heal'] as $action) {
            $this->postHp(
                $combatant,
                $action,
                '15',
                'invalid-token'
            );

            self::assertResponseStatusCodeSame(403);

            self::assertSame(
                'You can only modify your own character HP.',
                $this->responseJson()['error']
            );

            $combatantId = $combatant->getId();
            $this->em = static::getContainer()->get(
                EntityManagerInterface::class
            );
            $this->em->clear();

            $combatant = $this->em->find(
                EncounterCombatant::class,
                $combatantId
            );

            self::assertNotNull($combatant);

            self::assertSame(50, $combatant->getCurrentHp());
        }
    }

    public function testDmCanModifyAnotherPlayersCharacterHp(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $this->login('ROLE_DND_DM');

        $this->postHp($combatant, 'damage', '20');

        self::assertResponseIsSuccessful();

        self::assertSame(
            30,
            $this->responseJson()['currentHp']
        );

        $this->postHp($combatant, 'heal', '10');

        self::assertResponseIsSuccessful();

        self::assertSame(
            40,
            $this->responseJson()['currentHp']
        );

        $combatantId = $combatant->getId();
        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );
        $this->em->clear();

        $combatant = $this->em->find(
            EncounterCombatant::class,
            $combatantId
        );

        self::assertNotNull($combatant);

        self::assertSame(40, $combatant->getCurrentHp());
    }
}
