<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\EncounterCombatant;
use App\Entity\EncounterState;
use App\Entity\Role;
use App\Entity\User;
use App\Model\EncounterSideEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EncounterControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    /** @var list<array{class: class-string, id: int}> */
    private array $created = [];

    private ?int $originalActiveCombatantId = null;
    private ?int $originalRoundNumber = null;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $this->em = static::getContainer()->get(
            EntityManagerInterface::class
        );
    }

    protected function tearDown(): void
    {
        // Remove only records created by this test.
        if (isset($this->em) && $this->em->isOpen()) {
            if ($this->originalRoundNumber !== null) {
                $this->em->clear();
                $state = $this->em->find(EncounterState::class, 1);

                if ($state !== null) {
                    $activeCombatant = $this->originalActiveCombatantId !== null
                        ? $this->em->find(EncounterCombatant::class, $this->originalActiveCombatantId)
                        : null;

                    $state->setActiveCombatant($activeCombatant);
                    $state->setRoundNumber($this->originalRoundNumber);
                    $this->em->flush();
                }
            }

            foreach (array_reverse($this->created) as $record) {
                $entity = $this->em->find(
                    $record['class'],
                    $record['id']
                );

                if ($entity !== null) {
                    $this->em->remove($entity);
                }
            }

            $this->em->flush();
        }

        parent::tearDown();
    }

    private function remember(
        EncounterCombatant|Role|User $entity
    ): void {
        $this->created[] = [
            'class' => $entity::class,
            'id' => $entity->getId(),
        ];
    }

    /**
     * Decodes a JSON response after verifying its content.
     *
     * @return mixed
     */
    private function responseJson(): mixed
    {
        $content = $this->client->getResponse()->getContent();

        self::assertIsString($content);

        return json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    private function login(string $roleName): void
    {
        $role = $this->em
            ->getRepository(Role::class)
            ->findOneBy(['name' => $roleName]);

        if ($role === null) {
            $role = (new Role())->setName($roleName);

            $this->em->persist($role);
            $this->em->flush();

            $this->remember($role);
        }

        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('tester_' . $suffix)
            ->setEmail('tester_' . $suffix . '@example.test')
            ->setPassword('unused-test-password')
            ->setIsVerified(true)
            ->addAssignedRole($role);

        $this->em->persist($user);
        $this->em->flush();

        $this->remember($user);

        $this->client->loginUser($user);
    }

    private function combatant(
        EncounterSideEnum $side,
        int $hp = 50,
        int $max = 100,
        int $initiative = 12
    ): EncounterCombatant {
        $entity = (new EncounterCombatant())
            ->setName(
                'Test combatant ' . bin2hex(random_bytes(3))
            )
            ->setSide($side)
            ->setInitiative($initiative)
            ->setMaxHp($max)
            ->setCurrentHp($hp);

        $this->em->persist($entity);
        $this->em->flush();

        $this->remember($entity);

        return $entity;
    }

    /**
     * Gets the CSRF token from the rendered encounter form.
     */
    private function csrf(int $combatantId): string
    {
        $this->client->request(
            'GET',
            '/dnd/encounter'
        );

        self::assertResponseIsSuccessful();

        $crawler = $this->client->getCrawler();

        $form = $crawler->filter(
            sprintf(
                '.encounter-combatant[data-combatant-id="%d"] .encounter-hp-form',
                $combatantId
            )
        );

        self::assertCount(1, $form);

        $tokenInput = $form->filter(
            'input[name="_token"]'
        );

        self::assertCount(1, $tokenInput);

        $token = $tokenInput->attr('value');

        self::assertNotNull($token);

        return $token;
    }

    private function postHp(
        EncounterCombatant $combatant,
        string $action,
        string $amount,
        ?string $token = null
    ): void {
        $combatantId = $combatant->getId();

        $this->client->request(
            'POST',
            '/dnd/encounter/' . $combatantId . '/hp',
            [
                '_token' => $token ?? $this->csrf($combatantId),
                'action' => $action,
                'amount' => $amount,
            ]
        );
    }

    public function testAnonymousUserCannotAccessTracker(): void
    {
        $this->client->request('GET', '/dnd/encounter');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Access Restricted');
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

    public function testPlayerCanDamageAlly(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $entity = $this->combatant(
            EncounterSideEnum::ALLY
        );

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
        self::assertSame(18, $combatant->getInitiative());
    }

    public function testDmCanEditCombatantDetails(): void
    {
        $this->login('ROLE_DND_DM');

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant = $this->editCombatant($combatant, [
            'encounter_combatant[name]' => 'Updated Warrior',
            'encounter_combatant[initiative]' => '25',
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
