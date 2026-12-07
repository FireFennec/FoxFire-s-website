<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\DndCharacter;
use App\Entity\Role;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DndCharacterControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    /** @var list<array{class: class-string, id: int}> */
    private array $created = [];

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
            $this->em->clear();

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
        DndCharacter|Role|User $entity
    ): void {
        $this->created[] = [
            'class' => $entity::class,
            'id' => $entity->getId(),
        ];
    }

    /**
     * Creates a verified user with an optional assigned role.
     */
    private function createUser(
        ?string $roleName = null
    ): User {
        $suffix = bin2hex(random_bytes(6));

        $user = (new User())
            ->setUsername('tester_' . $suffix)
            ->setEmail('tester_' . $suffix . '@example.test')
            ->setPassword('unused-test-password')
            ->setIsVerified(true);

        if ($roleName !== null) {
            $role = $this->em
                ->getRepository(Role::class)
                ->findOneBy(['name' => $roleName]);

            if ($role === null) {
                $role = (new Role())->setName($roleName);

                $this->em->persist($role);
                $this->em->flush();

                $this->remember($role);
            }

            $user->addAssignedRole($role);
        }

        $this->em->persist($user);
        $this->em->flush();

        $this->remember($user);

        return $user;
    }

    private function login(
        ?string $roleName = null
    ): User {
        $user = $this->createUser($roleName);

        $this->client->loginUser($user);

        return $user;
    }

    /**
     * Creates a character owned by the specified user.
     */
    private function character(
        User $owner,
        int $maxHp = 100,
        int $armorClass = 15
    ): DndCharacter {
        $character = (new DndCharacter())
            ->setName(
                'Test character ' . bin2hex(random_bytes(6))
            )
            ->setOwner($owner)
            ->setMaxHp($maxHp)
            ->setArmorClass($armorClass);

        $this->em->persist($character);
        $this->em->flush();

        $this->remember($character);

        return $character;
    }

    /**
     * Retrieves a character directly from the database.
     */
    private function findCharacter(
        int $id
    ): ?DndCharacter {
        $this->em->clear();

        return $this->em->find(
            DndCharacter::class,
            $id
        );
    }

    /**
     * Retrieves the CSRF token from a character delete form.
     */
    private function deleteToken(int $characterId): string
    {
        $crawler = $this->client->request(
            'GET',
            '/dnd/character'
        );

        self::assertResponseIsSuccessful();

        $form = $crawler->filter(
            sprintf(
                'form[action="/dnd/character/%d/delete"]',
                $characterId
            )
        );

        self::assertCount(1, $form);

        $input = $form->filter('input[name="_token"]');

        self::assertCount(1, $input);

        $token = $input->attr('value');

        self::assertNotNull($token);

        return $token;
    }

    public function testAnonymousUserCannotAccessCharacters(): void
    {
        $this->client->request(
            'GET',
            '/dnd/character'
        );

        self::assertTrue(
            $this->client->getResponse()->isRedirection()
        );
    }

    public function testUserWithoutDndRoleCannotAccessCharacters(): void
    {
        $this->login();

        foreach ([
                     '/dnd/character',
                     '/dnd/character/new',
                 ] as $url) {
            $this->client->request('GET', $url);

            self::assertResponseStatusCodeSame(403);
        }
    }

    public function testPlayerCanOnlySeeOwnCharacters(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $otherPlayer = $this->createUser(
            'ROLE_DND_PLAYER'
        );

        $ownCharacter = $this->character($player);
        $otherCharacter = $this->character($otherPlayer);

        $crawler = $this->client->request(
            'GET',
            '/dnd/character'
        );

        self::assertResponseIsSuccessful();

        $content = $crawler->filter('.character-list')->text();

        self::assertStringContainsString(
            $ownCharacter->getName(),
            $content
        );

        self::assertStringNotContainsString(
            $otherCharacter->getName(),
            $content
        );
    }

    public function testDmCanSeeAllCharacters(): void
    {
        $dm = $this->login('ROLE_DND_DM');

        $player = $this->createUser(
            'ROLE_DND_PLAYER'
        );

        $dmCharacter = $this->character($dm);
        $playerCharacter = $this->character($player);

        $crawler = $this->client->request(
            'GET',
            '/dnd/character'
        );

        self::assertResponseIsSuccessful();

        $content = $crawler->filter('.character-list')->text();

        self::assertStringContainsString(
            $dmCharacter->getName(),
            $content
        );

        self::assertStringContainsString(
            $playerCharacter->getName(),
            $content
        );
    }

    public function testPlayerCanCreateCharacter(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $playerId = $player->getId();

        $name = 'New character ' . bin2hex(random_bytes(6));

        $crawler = $this->client->request(
            'GET',
            '/dnd/character/new'
        );

        self::assertResponseIsSuccessful();

        $form = $crawler
            ->selectButton('Add Character')
            ->form();

        $this->client->submit($form, [
            'dnd_character[name]' => $name,
            'dnd_character[maxHp]' => '120',
            'dnd_character[armorClass]' => '18',
        ]);

        $this->em->clear();

        $character = $this->em
            ->getRepository(DndCharacter::class)
            ->findOneBy(['name' => $name]);

        if ($character !== null) {
            $this->remember($character);
        }

        self::assertResponseRedirects('/dnd/character');
        self::assertNotNull($character);

        self::assertSame($name, $character->getName());
        self::assertSame(120, $character->getMaxHp());
        self::assertSame(18, $character->getArmorClass());

        self::assertSame(
            $playerId,
            $character->getOwner()?->getId()
        );
    }

    public function testPlayerCanEditOwnCharacter(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $characterId = $character->getId();
        $playerId = $player->getId();

        $crawler = $this->client->request(
            'GET',
            '/dnd/character/' . $characterId . '/edit'
        );

        self::assertResponseIsSuccessful();

        $form = $crawler
            ->selectButton('Save Changes')
            ->form();

        $this->client->submit($form, [
            'dnd_character[name]' => 'Updated Warrior',
            'dnd_character[maxHp]' => '150',
            'dnd_character[armorClass]' => '20',
        ]);

        self::assertResponseRedirects('/dnd/character');

        $updated = $this->findCharacter($characterId);

        self::assertNotNull($updated);

        self::assertSame(
            'Updated Warrior',
            $updated->getName()
        );

        self::assertSame(150, $updated->getMaxHp());
        self::assertSame(20, $updated->getArmorClass());

        self::assertSame(
            $playerId,
            $updated->getOwner()?->getId()
        );
    }

    public function testPlayerCannotEditAnotherPlayersCharacter(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $owner = $this->createUser('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $characterId = $character->getId();
        $originalName = $character->getName();

        $url = '/dnd/character/' . $characterId . '/edit';

        $this->client->request('GET', $url);

        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', $url, [
            'dnd_character' => [
                'name' => 'Unauthorized change',
                'maxHp' => '999',
                'armorClass' => '99',
            ],
        ]);

        self::assertResponseStatusCodeSame(403);

        $stored = $this->findCharacter($characterId);

        self::assertNotNull($stored);
        self::assertSame($originalName, $stored->getName());
        self::assertSame(100, $stored->getMaxHp());
        self::assertSame(15, $stored->getArmorClass());
    }

    public function testDmCannotEditAnotherPlayersCharacter(): void
    {
        $this->login('ROLE_DND_DM');

        $owner = $this->createUser('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $characterId = $character->getId();
        $originalName = $character->getName();

        $url = '/dnd/character/' . $characterId . '/edit';

        $this->client->request('GET', $url);

        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', $url, [
            'dnd_character' => [
                'name' => 'Unauthorized DM change',
                'maxHp' => '999',
                'armorClass' => '99',
            ],
        ]);

        self::assertResponseStatusCodeSame(403);

        $stored = $this->findCharacter($characterId);

        self::assertNotNull($stored);
        self::assertSame($originalName, $stored->getName());
        self::assertSame(100, $stored->getMaxHp());
        self::assertSame(15, $stored->getArmorClass());
    }

    public function testPlayerCanDeleteOwnCharacter(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $characterId = $character->getId();

        $token = $this->deleteToken($characterId);

        $this->client->request(
            'POST',
            '/dnd/character/' . $characterId . '/delete',
            [
                '_token' => $token,
            ]
        );

        self::assertResponseRedirects('/dnd/character');

        self::assertNull(
            $this->findCharacter($characterId)
        );
    }

    public function testPlayerCannotDeleteAnotherPlayersCharacter(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $owner = $this->createUser('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $characterId = $character->getId();

        $this->client->request(
            'POST',
            '/dnd/character/' . $characterId . '/delete',
            [
                '_token' => 'invalid-token',
            ]
        );

        self::assertResponseStatusCodeSame(403);

        self::assertNotNull(
            $this->findCharacter($characterId)
        );
    }

    public function testDmCannotDeleteAnotherPlayersCharacter(): void
    {
        $this->login('ROLE_DND_DM');

        $owner = $this->createUser('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $characterId = $character->getId();

        $this->client->request(
            'POST',
            '/dnd/character/' . $characterId . '/delete',
            [
                '_token' => 'invalid-token',
            ]
        );

        self::assertResponseStatusCodeSame(403);

        self::assertNotNull(
            $this->findCharacter($characterId)
        );
    }

    public function testInvalidCsrfTokenPreventsCharacterDeletion(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $characterId = $character->getId();

        $this->client->request(
            'POST',
            '/dnd/character/' . $characterId . '/delete',
            [
                '_token' => 'invalid-token',
            ]
        );

        self::assertResponseStatusCodeSame(403);

        self::assertNotNull(
            $this->findCharacter($characterId)
        );
    }

    public function testInvalidCharacterDataPreventsCreation(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $playerId = $player->getId();

        $invalidInputs = [
            ['name' => ''],
            ['name' => str_repeat('a', 101)],
            ['maxHp' => '0'],
            ['maxHp' => '-10'],
            ['maxHp' => ''],
            ['maxHp' => 'abc'],
            ['armorClass' => '-1'],
            ['armorClass' => ''],
            ['armorClass' => 'abc'],
        ];

        foreach ($invalidInputs as $changes) {
            $crawler = $this->client->request(
                'GET',
                '/dnd/character/new'
            );

            self::assertResponseIsSuccessful();

            $form = $crawler
                ->selectButton('Add Character')
                ->form();

            $data = array_replace([
                'name' => 'Invalid character ' . bin2hex(random_bytes(6)),
                'maxHp' => '100',
                'armorClass' => '15',
            ], $changes);

            $this->client->submit($form, [
                'dnd_character[name]' => $data['name'],
                'dnd_character[maxHp]' => $data['maxHp'],
                'dnd_character[armorClass]' => $data['armorClass'],
            ]);

            $this->em->clear();

            $characters = $this->em
                ->getRepository(DndCharacter::class)
                ->findBy(['owner' => $playerId]);

            foreach ($characters as $character) {
                $this->remember($character);
            }

            self::assertFalse(
                $this->client->getResponse()->isRedirection()
            );

            self::assertCount(0, $characters);
        }
    }
}
