<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LunchMenuRepository;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The picture of the daily menu ("almuerzo") of a restaurant. The public page shows only the picture.
 */
#[Entity(repositoryClass: LunchMenuRepository::class)]
#[UniqueEntity('restaurant')]
class LunchMenu
{
    #[Column, Id, GeneratedValue]
    public private(set) ?int $id = null;

    /**
     * Identifies the menu in the editor list, and is the alternative text of the picture.
     */
    #[Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $restaurant = '';

    /**
     * The file name in the directory "app.lunch_menu_dir". Set by LunchMenuStorage.
     */
    #[Column]
    public string $fileName = '';

    #[Column]
    public bool $published = true;

    /**
     * When an editor last saved the menu. Showing or hiding it does not count.
     */
    #[Column]
    public private(set) \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function touch(\DateTimeImmutable $now): void
    {
        $this->updatedAt = $now;
    }
}
