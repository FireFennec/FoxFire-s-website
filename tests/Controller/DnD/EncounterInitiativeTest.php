<?php

declare(strict_types=1);

namespace App\Tests\Controller\DnD;

use App\Entity\EncounterCombatant;
use App\Entity\EncounterState;
use App\Model\EncounterSideEnum;
use Doctrine\ORM\EntityManagerInterface;

final class EncounterInitiativeTest extends AbstractEncounterTestCase
{
    /**
     * Prepares an isolated initiative state for testing.
     */
    private function prepareInitiativeState(): void
    {
        $state = $this->em->find(EncounterState::class, 1);

        self::assertNotNull($state);

        self::assertSame(
            0,
            $this->em->getRepository(EncounterCombatant::class)->count([]),
            'Initiative tests require an empty encounter.'
        );

        $this->originalActiveCombatantId = $state->getActiveCombatant()?->getId();
        $this->originalRoundNumber = $state->getRoundNumber();

        $state->setActiveCombatant(null);
        $state->setRoundNumber(1);

        $this->em->flush();
    }

    /**
     * Submits an initiative action using its rendered CSRF token.
     */
    private function postInitiativeAction(string $action): void
    {
        $this->client->request('GET', '/dnd/encounter');

        self::assertResponseIsSuccessful();

        $formId = $action === 'reset'
            ? '#encounter-reset-form'
            : '#encounter-next-turn-form';

        $form = $this->client->getCrawler()->filter($formId);

        self::assertCount(1, $form);

        $tokenInput = $form->filter('input[name="_token"]');

        self::assertCount(1, $tokenInput);

        $token = $tokenInput->attr('value');

        self::assertNotNull($token);

        $this->client->request('POST', '/dnd/encounter/' . $action, [
            '_token' => $token,
        ]);
    }

    /**
     * Verifies the persisted encounter round and active combatant.
     */
    private function assertInitiativeState(
        ?int $activeCombatantId,
        int $roundNumber
    ): void {
        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->em->clear();

        $state = $this->em->find(EncounterState::class, 1);

        self::assertNotNull($state);

        self::assertSame(
            $activeCombatantId,
            $state->getActiveCombatant()?->getId()
        );

        self::assertSame(
            $roundNumber,
            $state->getRoundNumber()
        );
    }

    public function testEncounterStartsWithHighestInitiative(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $this->combatant(EncounterSideEnum::ALLY, initiative: 10);
        $highest = $this->combatant(EncounterSideEnum::ENEMY, initiative: 20);
        $this->combatant(EncounterSideEnum::ALLY, initiative: 15);

        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertTrue($json['success']);
        self::assertSame($highest->getId(), $json['activeCombatantId']);
        self::assertSame(1, $json['roundNumber']);

        $this->assertInitiativeState($highest->getId(), 1);
    }

    public function testNextTurnAdvancesToNextCombatant(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $first = $this->combatant(EncounterSideEnum::ALLY, initiative: 20);
        $second = $this->combatant(EncounterSideEnum::ENEMY, initiative: 20);
        $third = $this->combatant(EncounterSideEnum::ALLY, initiative: 10);

        foreach ([$first, $second, $third] as $combatant) {
            $this->postInitiativeAction('next-turn');

            self::assertResponseIsSuccessful();

            $json = $this->responseJson();

            self::assertSame($combatant->getId(), $json['activeCombatantId']);
            self::assertSame(1, $json['roundNumber']);

            $this->assertInitiativeState($combatant->getId(), 1);
        }
    }

    public function testNextTurnIncrementsRoundAfterLastCombatant(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $first = $this->combatant(EncounterSideEnum::ALLY, initiative: 20);
        $last = $this->combatant(EncounterSideEnum::ENEMY, initiative: 10);

        $expectedTurns = [
            [$first->getId(), 1],
            [$last->getId(), 1],
            [$first->getId(), 2],
            [$last->getId(), 2],
            [$first->getId(), 3],
        ];

        foreach ($expectedTurns as [$combatantId, $roundNumber]) {
            $this->postInitiativeAction('next-turn');

            self::assertResponseIsSuccessful();

            $json = $this->responseJson();

            self::assertSame($combatantId, $json['activeCombatantId']);
            self::assertSame($roundNumber, $json['roundNumber']);

            $this->assertInitiativeState($combatantId, $roundNumber);
        }
    }

    public function testNextTurnWithoutCombatantsResetsEncounterState(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $state = $this->em->find(
            EncounterState::class,
            1
        );

        self::assertNotNull($state);

        $state->setRoundNumber(3);

        $this->em->flush();

        $this->assertInitiativeState(null, 3);

        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertTrue($json['success']);
        self::assertNull($json['activeCombatantId']);
        self::assertSame(1, $json['roundNumber']);

        $this->assertInitiativeState(null, 1);
    }

    public function testResetEncounterRestoresInitialState(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $ally = $this->combatant(
            EncounterSideEnum::ALLY,
            hp: 35,
            max: 100,
            initiative: 20
        );

        $this->combatant(
            EncounterSideEnum::ENEMY,
            hp: 15,
            max: 50,
            initiative: 10
        );

        // Advance the encounter to round two.
        for ($i = 0; $i < 3; $i++) {
            $this->postInitiativeAction('next-turn');

            self::assertResponseIsSuccessful();
        }

        $this->assertInitiativeState($ally->getId(), 2);

        $this->client->request('GET', '/dnd/encounter/hp-status');

        self::assertResponseIsSuccessful();

        $before = $this->responseJson()['combatants'];

        $this->postInitiativeAction('reset');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertTrue($json['success']);
        self::assertNull($json['activeCombatantId']);
        self::assertSame(1, $json['roundNumber']);

        $this->assertInitiativeState(null, 1);

        $this->client->request('GET', '/dnd/encounter/hp-status');

        self::assertResponseIsSuccessful();

        $after = $this->responseJson();

        self::assertNull($after['activeCombatantId']);
        self::assertSame(1, $after['roundNumber']);
        self::assertSame($before, $after['combatants']);

        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $this->assertInitiativeState($ally->getId(), 1);
    }

    public function testPlayerCannotModifyEncounterInitiative(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY,
            initiative: 20
        );

        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $this->assertInitiativeState($combatant->getId(), 1);

        // Even a DM must provide a valid CSRF token.
        foreach (['next-turn', 'reset'] as $action) {
            $this->client->request('POST', '/dnd/encounter/' . $action, [
                '_token' => 'invalid-token',
            ]);

            self::assertResponseStatusCodeSame(403);

            $this->assertInitiativeState($combatant->getId(), 1);
        }

        $this->login('ROLE_DND_PLAYER');

        $this->client->request('GET', '/dnd/encounter');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#encounter-next-turn-form');
        self::assertSelectorNotExists('#encounter-reset-form');

        foreach (['next-turn', 'reset'] as $action) {
            $this->client->request('POST', '/dnd/encounter/' . $action);

            self::assertResponseStatusCodeSame(403);

            $this->assertInitiativeState($combatant->getId(), 1);
        }
    }

    public function testDeletingActiveCombatantAllowsEncounterToContinue(): void
    {
        $this->login('ROLE_DND_DM');
        $this->prepareInitiativeState();

        $first = $this->combatant(
            EncounterSideEnum::ALLY,
            initiative: 25
        );

        $second = $this->combatant(
            EncounterSideEnum::ENEMY,
            initiative: 20
        );

        $third = $this->combatant(
            EncounterSideEnum::ALLY,
            initiative: 10
        );

        $firstId = $first->getId();
        $secondId = $second->getId();
        $thirdId = $third->getId();

        // Start the encounter.
        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $this->assertInitiativeState($firstId, 1);

        // Get the CSRF token from the active combatant's delete form.
        $this->client->request(
            'GET',
            '/dnd/encounter'
        );

        self::assertResponseIsSuccessful();

        $deleteForm = $this->client->getCrawler()->filter(
            sprintf(
                'form[action="/dnd/encounter/%d/delete"]',
                $firstId
            )
        );

        self::assertCount(1, $deleteForm);

        $tokenInput = $deleteForm->filter(
            'input[name="_token"]'
        );

        self::assertCount(1, $tokenInput);

        $token = $tokenInput->attr('value');

        self::assertNotNull($token);

        // Delete the currently active combatant.
        $this->client->request(
            'POST',
            '/dnd/encounter/' . $firstId . '/delete',
            [
                '_token' => $token,
            ]
        );

        self::assertResponseRedirects('/dnd/encounter');

        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->em->clear();

        // Verify that only the selected combatant was deleted.
        self::assertNull(
            $this->em->find(EncounterCombatant::class, $firstId)
        );

        self::assertNotNull(
            $this->em->find(EncounterCombatant::class, $secondId)
        );

        self::assertNotNull(
            $this->em->find(EncounterCombatant::class, $thirdId)
        );

        // The database must clear the deleted active combatant reference.
        $this->assertInitiativeState(null, 1);

        // Continue with the highest remaining initiative.
        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $json = $this->responseJson();

        self::assertTrue($json['success']);
        self::assertSame($secondId, $json['activeCombatantId']);
        self::assertSame(1, $json['roundNumber']);

        $this->assertInitiativeState($secondId, 1);

        // Verify that the remaining initiative order still works.
        $this->postInitiativeAction('next-turn');

        self::assertResponseIsSuccessful();

        $this->assertInitiativeState($thirdId, 1);
    }
}
