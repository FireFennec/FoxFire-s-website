<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\ProfilePictureService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ProfilePictureServiceTest extends TestCase
{
    private string $directory;
    private ProfilePictureService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'profile_picture_test_'
            . bin2hex(random_bytes(8));

        (new Filesystem())->mkdir($this->directory);

        $this->service = new ProfilePictureService(
            $this->directory . DIRECTORY_SEPARATOR . 'uploads'
        );
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);

        parent::tearDown();
    }

    public function testUploadCreatesResizedWebpImage(): void
    {
        $file = $this->createImage(800, 400);

        $filename = $this->service->upload($file);

        self::assertMatchesRegularExpression(
            '/\A[a-f0-9]{32}\.webp\z/',
            $filename
        );

        self::assertTrue($this->service->exists($filename));

        $imageInfo = getimagesize(
            $this->service->getPath($filename)
        );

        self::assertNotFalse($imageInfo);
        self::assertSame(256, $imageInfo[0]);
        self::assertSame(256, $imageInfo[1]);
        self::assertSame(IMAGETYPE_WEBP, $imageInfo[2]);
    }

    public function testInvalidImageIsRejected(): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . 'invalid.png';

        file_put_contents($path, 'This is not an image.');

        $file = new UploadedFile(
            $path,
            'invalid.png',
            'image/png',
            null,
            true
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid image file.');

        $this->service->upload($file);
    }

    public function testOversizedFileIsRejected(): void
    {
        $path = $this->directory . DIRECTORY_SEPARATOR . 'large.png';

        file_put_contents(
            $path,
            str_repeat('a', 2 * 1024 * 1024 + 1)
        );

        $file = new UploadedFile(
            $path,
            'large.png',
            'image/png',
            null,
            true
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'The image must not exceed 2 MB.'
        );

        $this->service->upload($file);
    }

    public function testOversizedImageDimensionsAreRejected(): void
    {
        $file = $this->createImage(4097, 100);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid image dimensions.');

        $this->service->upload($file);
    }

    public function testRemoveDeletesStoredImage(): void
    {
        $filename = $this->service->upload(
            $this->createImage()
        );

        self::assertTrue($this->service->exists($filename));

        $this->service->remove($filename);

        self::assertFalse($this->service->exists($filename));
    }

    public function testPathTraversalIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->getPath('../example.webp');
    }

    private function createImage(
        int $width = 400,
        int $height = 400
    ): UploadedFile {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . bin2hex(random_bytes(8))
            . '.png';

        $image = imagecreatetruecolor($width, $height);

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
}
