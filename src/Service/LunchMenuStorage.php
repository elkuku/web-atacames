<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\LunchMenu;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[AsEntityListener(event: Events::postRemove, method: 'deleteFile', entity: LunchMenu::class)]
final readonly class LunchMenuStorage
{
    public function __construct(
        #[Autowire(param: 'app.lunch_menu_dir')]
        private string $directory,
        private Filesystem $filesystem,
    ) {
    }

    /**
     * Stores the picture under a random name and deletes the previous one.
     * The new name makes browsers load the new menu instead of a cached picture.
     */
    public function replace(LunchMenu $menu, UploadedFile $file): void
    {
        // The extension comes from the content of the file, not from the name the client sent.
        $name = \bin2hex(\random_bytes(16)).'.'.$file->guessExtension();
        $file->move($this->directory, $name);

        $this->deleteFile($menu);
        $menu->fileName = $name;
    }

    public function deleteFile(LunchMenu $menu): void
    {
        if ('' !== $menu->fileName) {
            $this->filesystem->remove($this->directory.'/'.$menu->fileName);
        }
    }
}
