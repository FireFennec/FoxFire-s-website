<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Filesystem\Filesystem;

class ProfilePictureService
{
    private const IMAGE_SIZE = 256;
    private const IMAGE_QUALITY = 85;
    private const MAX_FILE_SIZE = 2 * 1024 * 1024;
    private const MAX_IMAGE_DIMENSION = 4096;

    public function __construct(
        #[Autowire('%app.profile_pictures_directory%')]
        private readonly string $profilePicturesDirectory,
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new \RuntimeException('The uploaded file is invalid.');
        }

        $fileSize = $file->getSize();

        if ($fileSize === false || $fileSize === 0 || $fileSize > self::MAX_FILE_SIZE) {
            throw new \RuntimeException('The image must not exceed 2 MB.');
        }

        $imageInfo = @getimagesize($file->getPathname());

        if ($imageInfo === false) {
            throw new \RuntimeException('Invalid image file.');
        }

        [$width, $height, $type] = $imageInfo;

        if (
            $width <= 0
            || $height <= 0
            || $width > self::MAX_IMAGE_DIMENSION
            || $height > self::MAX_IMAGE_DIMENSION
        ) {
            throw new \RuntimeException('Invalid image dimensions.');
        }

        $sourceImage = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getPathname()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getPathname()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getPathname()),
            default => throw new \RuntimeException('Unsupported image format.'),
        };

        if ($sourceImage === false) {
            throw new \RuntimeException('Unable to process the image.');
        }

        $cropSize = min($width, $height);

        $sourceX = (int) (($width - $cropSize) / 2);
        $sourceY = (int) (($height - $cropSize) / 2);

        $targetImage = imagecreatetruecolor(
            self::IMAGE_SIZE,
            self::IMAGE_SIZE
        );
        if ($targetImage === false) {
            throw new \RuntimeException('Unable to create the profile picture.');
        }

        imagealphablending($targetImage, false);
        imagesavealpha($targetImage, true);

        if (!imagecopyresampled(
            $targetImage,
            $sourceImage,
            0,
            0,
            $sourceX,
            $sourceY,
            self::IMAGE_SIZE,
            self::IMAGE_SIZE,
            $cropSize,
            $cropSize
        )) {
            throw new \RuntimeException('Unable to resize the profile picture.');
        }

        $filesystem = new Filesystem();
        $filesystem->mkdir($this->profilePicturesDirectory);

        $filename = bin2hex(random_bytes(16)) . '.webp';

        $path = $this->getPath($filename);

        if (!imagewebp($targetImage, $path, self::IMAGE_QUALITY)
            || !is_file($path)
            || filesize($path) === 0
        ) {
            $filesystem->remove($path);

            throw new \RuntimeException('Unable to save the profile picture.');
        }

        return $filename;
    }

    public function remove(?string $filename): void
    {
        if ($filename === null) {
            return;
        }

        $filesystem = new Filesystem();
        $filesystem->remove($this->getPath($filename));
    }

    public function getPath(string $filename): string
    {
        if (preg_match('/\A[a-f0-9]{32}\.webp\z/', $filename) !== 1) {
            throw new \InvalidArgumentException('Invalid profile picture filename.');
        }

        return $this->profilePicturesDirectory
            . DIRECTORY_SEPARATOR
            . $filename;
    }

    public function exists(?string $filename): bool
    {
        if ($filename === null) {
            return false;
        }

        return is_file($this->getPath($filename));
    }
}
