<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Role;
use App\Service\ProfilePictureService;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class AccountControllerTest extends WebTestCase
{
    private const CURRENT_PASSWORD = 'ValidPassword123';
    private const NEW_PASSWORD = 'NewPassword456';
    private array $temporaryImagePaths = [];
    private array $profilePictureFilenames = [];

    public function testGuestCannotAccessAccount(): void
    {
        $client = static::createClient();
        $client->request('GET', '/account');

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    public function testGuestCannotAccessChangePassword(): void
    {
        $client = static::createClient();
        $client->request('GET', '/account/change-password');

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    public function testAccountDisplaysAuthenticatedUserDetails(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $client->request('GET', '/account');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'My Account');
        self::assertSelectorTextContains('body', (string) $user->getUsername());
        self::assertSelectorTextContains('body', (string) $user->getEmail());
        self::assertSelectorTextContains('body', 'Not verified');
        self::assertSelectorTextContains('body', 'User');
        self::assertSelectorExists('a[href="/account/change-password"]');
        self::assertSelectorNotExists(
            '.account-details a[href="/admin"]'
        );
    }

    public function testChangePasswordPageLoads(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser());

        $crawler = $client->request('GET', '/account/change-password');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Change Password');
        self::assertCount(1, $crawler->filter('input[name="change_password[currentPassword]"]'));
        self::assertCount(1, $crawler->filter('input[name="change_password[newPassword][first]"]'));
        self::assertCount(1, $crawler->filter('input[name="change_password[newPassword][second]"]'));
    }

    public function testValidPasswordChangePersistsHashedPassword(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $userId = $user->getId();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $this->submitPasswordChange($client, self::CURRENT_PASSWORD, self::NEW_PASSWORD);

        self::assertResponseRedirects('/account');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $updatedUser = $em->getRepository(User::class)->find($userId);
        self::assertInstanceOf(User::class, $updatedUser);
        self::assertNotSame($oldHash, $updatedUser->getPassword());
        self::assertNotSame(self::NEW_PASSWORD, $updatedUser->getPassword());

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($updatedUser, self::NEW_PASSWORD));
        self::assertFalse($hasher->isPasswordValid($updatedUser, self::CURRENT_PASSWORD));
    }

    public function testIncorrectCurrentPasswordIsRejected(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $this->submitPasswordChange($client, 'IncorrectPassword123', self::NEW_PASSWORD);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The current password is incorrect.');
        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testSamePasswordIsRejected(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $this->submitPasswordChange($client, self::CURRENT_PASSWORD, self::CURRENT_PASSWORD);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The new password must be different from the current password.');
        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testMismatchedNewPasswordsAreRejected(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $this->submitPasswordChange($client, self::CURRENT_PASSWORD, self::NEW_PASSWORD, 'DifferentPassword789');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The passwords do not match.');
        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testWeakNewPasswordIsRejected(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $this->submitPasswordChange($client, self::CURRENT_PASSWORD, 'lowercaseonly');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Password must contain at least one uppercase letter.');
        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testInvalidCsrfTokenPreventsPasswordChange(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $client->request('GET', '/account/change-password');
        $client->request('POST', '/account/change-password', [
            'change_password' => [
                'currentPassword' => self::CURRENT_PASSWORD,
                'newPassword' => [
                    'first' => self::NEW_PASSWORD,
                    'second' => self::NEW_PASSWORD,
                ],
                '_token' => 'invalid-csrf-token',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The CSRF token is invalid. Please try to resubmit the form.');
        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testMissingCsrfTokenPreventsPasswordChange(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();
        $client->loginUser($user);

        $client->request('GET', '/account/change-password');
        $client->request('POST', '/account/change-password', [
            'change_password' => [
                'currentPassword' => self::CURRENT_PASSWORD,
                'newPassword' => [
                    'first' => self::NEW_PASSWORD,
                    'second' => self::NEW_PASSWORD,
                ],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The CSRF token is invalid. Please try to resubmit the form.');
        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testAdministratorAccountDisplaysAdministrationLink(): void
    {
        $client = static::createClient();
        $user = $this->createUser();

        $em = static::getContainer()->get(EntityManagerInterface::class);

        // Reuse the existing administrator role or create it if necessary.
        $role = $em->getRepository(Role::class)->findOneBy([
            'name' => 'ROLE_SUPER_ADMIN',
        ]);

        if ($role === null) {
            $role = (new Role())->setName('ROLE_SUPER_ADMIN');

            $em->persist($role);
        }

        $user->addAssignedRole($role);

        $em->flush();

        $client->loginUser($user);
        $client->request('GET', '/account');

        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains(
            '.account-details',
            'Administrator'
        );

        self::assertSelectorTextContains(
            '.account-details a[href="/admin"]',
            'Administration'
        );
    }

    public function testShortNewPasswordIsRejected(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $oldHash = $user->getPassword();

        $client->loginUser($user);

        // The password contains uppercase and lowercase letters,
        // but does not meet the minimum length requirement.
        $this->submitPasswordChange(
            $client,
            self::CURRENT_PASSWORD,
            'Abcdef123'
        );

        self::assertResponseStatusCodeSame(422);

        self::assertSelectorTextContains(
            'body',
            'Password must contain at least 10 characters.'
        );

        $this->assertPasswordUnchanged($user, $oldHash);
    }

    public function testPasswordChangeDoesNotAffectOtherUsers(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $otherUser = $this->createUser();

        $userId = $user->getId();
        $otherUserId = $otherUser->getId();

        $oldHash = $user->getPassword();
        $otherUserOldHash = $otherUser->getPassword();

        $client->loginUser($user);

        $this->submitPasswordChange(
            $client,
            self::CURRENT_PASSWORD,
            self::NEW_PASSWORD
        );

        self::assertResponseRedirects('/account');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        $repository = $em->getRepository(User::class);

        $updatedUser = $repository->find($userId);
        $unchangedUser = $repository->find($otherUserId);

        self::assertInstanceOf(User::class, $updatedUser);
        self::assertInstanceOf(User::class, $unchangedUser);

        $hasher = static::getContainer()->get(
            UserPasswordHasherInterface::class
        );

        // Verify that the authenticated user's password has changed.
        self::assertNotSame(
            $oldHash,
            $updatedUser->getPassword()
        );

        self::assertTrue(
            $hasher->isPasswordValid(
                $updatedUser,
                self::NEW_PASSWORD
            )
        );

        // Verify that the other user's password remains unchanged.
        self::assertSame(
            $otherUserOldHash,
            $unchangedUser->getPassword()
        );

        self::assertTrue(
            $hasher->isPasswordValid(
                $unchangedUser,
                self::CURRENT_PASSWORD
            )
        );

        self::assertFalse(
            $hasher->isPasswordValid(
                $unchangedUser,
                self::NEW_PASSWORD
            )
        );
    }

    public function testGuestCannotAccessProfilePictureEndpoints(): void
    {
        $client = static::createClient();

        $endpoints = [
            ['GET', '/account/profile-picture'],
            ['POST', '/account/profile-picture'],
            ['GET', '/account/profile-picture/image'],
            ['POST', '/account/profile-picture/remove'],
        ];

        foreach ($endpoints as [$method, $url]) {
            $client->request($method, $url);

            self::assertResponseRedirects();

            self::assertStringContainsString(
                '/login',
                (string) $client->getResponse()->headers->get('Location')
            );
        }
    }

    public function testAccountDisplaysDefaultProfilePicture(): void
    {
        $client = static::createClient();
        $user = $this->createUser();

        $client->loginUser($user);

        $crawler = $client->request('GET', '/account');

        self::assertResponseIsSuccessful();

        self::assertSelectorExists('.account-avatar');

        self::assertStringContainsString(
            'default-profile-picture',
            (string) $crawler->filter('.account-avatar')->attr('src')
        );

        self::assertSelectorExists(
            'a[href="/account/profile-picture"]'
        );

        self::assertSelectorNotExists(
            'form[action="/account/profile-picture/remove"]'
        );
    }

    public function testProfilePictureCanBeUploaded(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $userId = $user->getId();

        $client->loginUser($user);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $filename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($filename);

        self::assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\.webp\z/',
            $filename
        );

        self::assertTrue(
            $this->getProfilePictureService()->exists($filename)
        );

        $crawler = $client->followRedirect();

        self::assertResponseIsSuccessful();

        self::assertSame(
            '/account/profile-picture/image?v=' . $filename,
            $crawler->filter('.account-avatar')->attr('src')
        );

        self::assertSelectorExists(
            'form[action="/account/profile-picture/remove"]'
        );

        $client->request(
            'GET',
            '/account/profile-picture/image'
        );

        self::assertResponseIsSuccessful();

        self::assertResponseHeaderSame(
            'Content-Type',
            'image/webp'
        );
    }

    public function testProfilePictureCanBeReplaced(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $userId = $user->getId();

        $client->loginUser($user);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $oldFilename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($oldFilename);

        self::assertTrue(
            $this->getProfilePictureService()->exists($oldFilename)
        );

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $newFilename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($newFilename);
        self::assertNotSame($oldFilename, $newFilename);

        $service = $this->getProfilePictureService();

        self::assertFalse($service->exists($oldFilename));
        self::assertTrue($service->exists($newFilename));

        $crawler = $client->followRedirect();

        self::assertResponseIsSuccessful();

        self::assertSame(
            '/account/profile-picture/image?v=' . $newFilename,
            $crawler->filter('.account-avatar')->attr('src')
        );
    }

    public function testProfilePictureCanBeRemoved(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $userId = $user->getId();

        $client->loginUser($user);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $filename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($filename);

        self::assertTrue(
            $this->getProfilePictureService()->exists($filename)
        );

        $this->submitProfilePictureRemoval($client);

        self::assertResponseRedirects('/account');

        self::assertNull(
            $this->getStoredProfilePicture($userId)
        );

        self::assertFalse(
            $this->getProfilePictureService()->exists($filename)
        );

        $crawler = $client->followRedirect();

        self::assertResponseIsSuccessful();

        self::assertStringContainsString(
            'default-profile-picture',
            (string) $crawler->filter('.account-avatar')->attr('src')
        );

        self::assertSelectorNotExists(
            'form[action="/account/profile-picture/remove"]'
        );
    }

    public function testInvalidProfilePictureIsRejected(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $userId = $user->getId();

        $client->loginUser($user);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $oldFilename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($oldFilename);

        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . bin2hex(random_bytes(16))
            . '.png';

        $this->temporaryImagePaths[] = $path;

        file_put_contents($path, 'This is not a valid image.');

        $file = new UploadedFile(
            $path,
            'invalid.png',
            'image/png',
            null,
            true
        );

        $this->submitProfilePicture($client, $file);

        self::assertResponseStatusCodeSame(422);

        self::assertSame(
            $oldFilename,
            $this->getStoredProfilePicture($userId)
        );

        self::assertTrue(
            $this->getProfilePictureService()->exists($oldFilename)
        );
    }

    public function testInvalidCsrfTokenPreventsProfilePictureRemoval(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $userId = $user->getId();

        $client->loginUser($user);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $filename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($filename);

        $client->request(
            'POST',
            '/account/profile-picture/remove',
            ['_token' => 'invalid-csrf-token']
        );

        self::assertResponseStatusCodeSame(403);

        self::assertSame(
            $filename,
            $this->getStoredProfilePicture($userId)
        );

        self::assertTrue(
            $this->getProfilePictureService()->exists($filename)
        );
    }

    public function testProfilePictureChangesDoNotAffectOtherUsers(): void
    {
        $client = static::createClient();

        $user = $this->createUser();
        $otherUser = $this->createUser();

        $userId = $user->getId();
        $otherUserId = $otherUser->getId();

        // Upload the other user's profile picture.
        $client->loginUser($otherUser);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $otherFilename = $this->getStoredProfilePicture(
            $otherUserId
        );

        self::assertNotNull($otherFilename);

        // Upload the first user's profile picture.
        $client->restart();
        $client->loginUser($user);

        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $filename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($filename);
        self::assertNotSame($otherFilename, $filename);

        // Replace the first user's profile picture.
        $this->submitProfilePicture(
            $client,
            $this->createProfilePictureUpload()
        );

        self::assertResponseRedirects('/account');

        $newFilename = $this->getStoredProfilePicture($userId);

        self::assertNotNull($newFilename);
        self::assertNotSame($filename, $newFilename);

        self::assertSame(
            $otherFilename,
            $this->getStoredProfilePicture($otherUserId)
        );

        self::assertTrue(
            $this->getProfilePictureService()->exists($otherFilename)
        );

        // Remove the first user's profile picture.
        $this->submitProfilePictureRemoval($client);

        self::assertResponseRedirects('/account');

        self::assertNull(
            $this->getStoredProfilePicture($userId)
        );

        self::assertFalse(
            $this->getProfilePictureService()->exists($newFilename)
        );

        // Verify that the other user's profile picture remains unchanged.
        self::assertSame(
            $otherFilename,
            $this->getStoredProfilePicture($otherUserId)
        );

        self::assertTrue(
            $this->getProfilePictureService()->exists($otherFilename)
        );
    }

    private function submitPasswordChange(
        KernelBrowser $client,
        string $currentPassword,
        string $newPassword,
        ?string $confirmation = null
    ): void {
        $client->request('GET', '/account/change-password');
        $client->submitForm('Change Password', [
            'change_password[currentPassword]' => $currentPassword,
            'change_password[newPassword][first]' => $newPassword,
            'change_password[newPassword][second]' => $confirmation ?? $newPassword,
        ]);
    }

    private function assertPasswordUnchanged(User $user, ?string $oldHash): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $updatedUser = $em->getRepository(User::class)->find($user->getId());
        self::assertInstanceOf(User::class, $updatedUser);
        self::assertSame($oldHash, $updatedUser->getPassword());
    }

    private function createUser(): User
    {
        $suffix = bin2hex(random_bytes(6));
        $user = (new User())
            ->setUsername('test_' . $suffix)
            ->setEmail('test_' . $suffix . '@example.test');

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, self::CURRENT_PASSWORD));

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        return $user;
    }

    private function createProfilePictureUpload(): UploadedFile
    {
        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . bin2hex(random_bytes(16))
            . '.png';

        $this->temporaryImagePaths[] = $path;

        $image = imagecreatetruecolor(400, 300);

        self::assertNotFalse($image);

        $color = imagecolorallocate($image, 150, 30, 30);

        imagefill($image, 0, 0, $color);

        self::assertTrue(imagepng($image, $path));

        return new UploadedFile(
            $path,
            basename($path),
            'image/png',
            null,
            true
        );
    }

    private function submitProfilePicture(
        KernelBrowser $client,
        UploadedFile $file
    ): void {
        $crawler = $client->request(
            'GET',
            '/account/profile-picture'
        );

        $token = $crawler
            ->filter('input[name="profile_picture[_token]"]')
            ->attr('value');

        $client->request(
            'POST',
            '/account/profile-picture',
            [
                'profile_picture' => [
                    '_token' => $token,
                ],
            ],
            [
                'profile_picture' => [
                    'profilePicture' => $file,
                ],
            ]
        );
    }

    private function getStoredProfilePicture(int $userId): ?string
    {
        $em = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $em->clear();

        $user = $em->getRepository(User::class)->find($userId);

        self::assertInstanceOf(User::class, $user);

        $filename = $user->getProfilePicture();

        if ($filename !== null) {
            $this->profilePictureFilenames[] = $filename;
        }

        return $filename;
    }

    private function getProfilePictureService(): ProfilePictureService
    {
        return static::getContainer()->get(
            ProfilePictureService::class
        );
    }

    private function submitProfilePictureRemoval(
        KernelBrowser $client
    ): void {
        $crawler = $client->request('GET', '/account');

        $token = $crawler
            ->filter(
                'form[action="/account/profile-picture/remove"] input[name="_token"]'
            )
            ->attr('value');

        $client->request(
            'POST',
            '/account/profile-picture/remove',
            ['_token' => $token]
        );
    }

    protected function tearDown(): void
    {
        try {
            if ($this->profilePictureFilenames !== []) {
                $service = $this->getProfilePictureService();

                foreach (array_unique($this->profilePictureFilenames) as $filename) {
                    $service->remove($filename);
                }
            }
        } finally {
            (new Filesystem())->remove(
                $this->temporaryImagePaths
            );

            parent::tearDown();
        }
    }
}
