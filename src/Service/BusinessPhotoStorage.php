<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Business;
use App\Entity\BusinessPhoto;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[AsEntityListener(event: Events::postRemove, method: 'deleteFile', entity: BusinessPhoto::class)]
final readonly class BusinessPhotoStorage
{
    public function __construct(
        #[Autowire(param: 'app.business_photo_dir')]
        private string $directory,
        private Filesystem $filesystem,
    ) {
    }

    /**
     * Stores the photo under a random name, after the other photos of the business.
     */
    public function add(Business $business, UploadedFile $file): void
    {
        // The extension comes from the content of the file, not from the name the client sent.
        $name = \bin2hex(\random_bytes(16)).'.'.$file->guessExtension();
        $file->move($this->directory, $name);

        $business->addPhoto($name);
    }

    public function deleteFile(BusinessPhoto $photo): void
    {
        $this->filesystem->remove($this->directory.'/'.$photo->fileName);
    }
}
