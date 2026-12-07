<?php

declare(strict_types=1);

namespace App\Tests\Controller\DnD;

use App\Model\EncounterSideEnum;
use Symfony\Component\Asset\Packages;

final class EncounterImageTest extends AbstractEncounterTestCase
{
    public function testUnlinkedCombatantUsesDefaultDiceIcon(): void
    {
        $this->login('ROLE_DND_PLAYER');

        $combatant = $this->combatant(
            EncounterSideEnum::ENEMY
        );

        $assets = static::getContainer()->get(Packages::class);

        $expectedUrl = $assets->getUrl('images/icons/d20.svg');

        $this->client->request(
            'GET',
            '/dnd/encounter/' . $combatant->getId() . '/image'
        );

        self::assertResponseRedirects($expectedUrl);
    }

    public function testLinkedCharacterWithoutProfilePictureUsesDefaultAvatar(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $assets = static::getContainer()->get(Packages::class);

        $expectedUrl = $assets->getUrl(
            'images/default-profile-picture.svg'
        );

        $this->client->request(
            'GET',
            '/dnd/encounter/' . $combatant->getId() . '/image'
        );

        self::assertResponseRedirects($expectedUrl);

        self::assertStringContainsString(
            'no-store',
            $this->client->getResponse()
                ->headers->get('Cache-Control', '')
        );
    }

    public function testPlayerCanAccessAnotherPlayersEncounterAvatar(): void
    {
        $owner = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $this->login('ROLE_DND_PLAYER');

        $assets = static::getContainer()->get(Packages::class);

        $expectedUrl = $assets->getUrl(
            'images/default-profile-picture.svg'
        );

        $this->client->request(
            'GET',
            '/dnd/encounter/' . $combatant->getId() . '/image'
        );

        self::assertResponseRedirects($expectedUrl);
    }

    public function testPlayerCannotAccessAnotherPlayersCharacterProfileImage(): void
    {
        $owner = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $this->login('ROLE_DND_PLAYER');

        $this->client->request(
            'GET',
            '/dnd/character/' . $character->getId() . '/image'
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testDmCanAccessAnotherPlayersCharacterProfileImage(): void
    {
        $owner = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($owner);

        $this->login('ROLE_DND_DM');

        $assets = static::getContainer()->get(Packages::class);

        $expectedUrl = $assets->getUrl(
            'images/default-profile-picture.svg'
        );

        $this->client->request(
            'GET',
            '/dnd/character/' . $character->getId() . '/image'
        );

        self::assertResponseRedirects($expectedUrl);
    }

    public function testLinkedCharacterDisplaysAvatarInEncounter(): void
    {
        $player = $this->login('ROLE_DND_PLAYER');

        $character = $this->character($player);

        $combatant = $this->combatant(
            EncounterSideEnum::ALLY
        );

        $combatant->setCharacter($character);

        $this->em->flush();

        $crawler = $this->client->request(
            'GET',
            '/dnd/encounter'
        );

        self::assertResponseIsSuccessful();

        $avatar = $crawler->filter(
            sprintf(
                '.encounter-combatant[data-combatant-id="%d"] .encounter-character-avatar',
                $combatant->getId()
            )
        );

        self::assertCount(1, $avatar);

        self::assertSame(
            '/dnd/encounter/' . $combatant->getId() . '/image',
            $avatar->attr('src')
        );
    }
}
