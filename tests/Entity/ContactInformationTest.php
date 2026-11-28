<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\ContactInformation;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ContactInformationTest extends KernelTestCase
{
    public function testValidPlatformLinksAreAccepted(): void
    {
        self::bootKernel();

        $validator = static::getContainer()->get(
            ValidatorInterface::class
        );

        $platforms = [
            'setXLink' => [
                'https://x.com/testprofile',
                'https://www.x.com/testprofile',
                'https://twitter.com/testprofile',
                'https://www.twitter.com/testprofile',
            ],
            'setBarqLink' => [
                'https://barq.app/@testprofile',
                'https://www.barq.app/@testprofile',
            ],
            'setSteamLink' => [
                'https://steamcommunity.com/id/testprofile',
                'https://www.steamcommunity.com/id/testprofile',
            ],
            'setGithubLink' => [
                'https://github.com/testprofile',
                'https://www.github.com/testprofile',
            ],
            'setSpotifyLink' => [
                'https://open.spotify.com/user/testprofile',
            ],
        ];

        foreach ($platforms as $setter => $urls) {
            foreach ($urls as $url) {
                $contact = (new ContactInformation())
                    ->setEmail(
                        'contact_' . bin2hex(random_bytes(6))
                        . '@example.test'
                    );

                $contact->$setter($url);

                $violations = $validator->validate($contact);

                self::assertCount(
                    0,
                    $violations,
                    sprintf(
                        'Valid platform URL rejected: %s. Violations: %s',
                        $url,
                        (string) $violations
                    )
                );
            }
        }
    }
}
