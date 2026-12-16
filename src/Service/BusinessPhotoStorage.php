<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Business;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class BusinessPhotoStorage
{
    public function __construct(
        #[Autowire(param: 'app.business_photo_dir')]
        private string $directory,
        private Filesystem $filesystem,
    ) {
    }

    /**
     * Stores the photo under a random name and deletes the previous photo.
     */
    public function replace(Business $business, UploadedFile $file): void
    {
        // The extension comes from the content of the file, not from the name the client sent.
        $name = \bin2hex(\random_bytes(16)).'.'.$file->guessExtension();
        $file->move($this->directory, $name);

        $this->remove($business);
        $business->photo = $name;
    }

    public function remove(Business $business): void
    {
        if (null !== $business->photo) {
            $this->filesystem->remove($this->directory.'/'.$business->photo);
            $business->photo = null;
        }
    }
}
