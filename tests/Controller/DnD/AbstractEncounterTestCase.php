<?php

declare(strict_types=1);

namespace App\Tests\Controller\DnD;

use App\Entity\EncounterCombatant;
use App\Entity\EncounterState;
use App\Entity\Role;
use App\Entity\User;
use App\Model\EncounterSideEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\DndCharacter;

abstract class AbstractEncounterTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    /** @var list<array{class: class-string, id: int}> */
    private array $created = [];

    protected ?int $originalActiveCombatantId = null;
    protected ?int $originalRoundNumber = null;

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

    protected function remember(
        DndCharacter|EncounterCombatant|Role|User $entity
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
    protected function responseJson(): mixed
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

    protected function login(string $roleName): User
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

        return $user;
    }

    protected function character(
        User $owner,
        int $maxHp = 100,
        int $armorClass = 10
    ): DndCharacter {
        $character = (new DndCharacter())
            ->setName(
                'Test character ' . bin2hex(random_bytes(3))
            )
            ->setOwner($owner)
            ->setMaxHp($maxHp)
            ->setArmorClass($armorClass);

        $this->em->persist($character);
        $this->em->flush();

        $this->remember($character);

        return $character;
    }

    protected function combatant(
        EncounterSideEnum $side,
        int $hp = 50,
        int $max = 100,
        int $initiative = 12,
        int $armorClass = 10
    ): EncounterCombatant {
        $entity = (new EncounterCombatant())
            ->setName(
                'Test combatant ' . bin2hex(random_bytes(3))
            )
            ->setSide($side)
            ->setInitiative($initiative)
            ->setMaxHp($max)
            ->setArmorClass($armorClass)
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

    protected function postHp(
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
}
