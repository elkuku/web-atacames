<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\ManyToOne;

#[Entity]
class BusinessPhoto
{
    #[Column, Id, GeneratedValue]
    public private(set) ?int $id = null;

    public function __construct(
        #[ManyToOne(inversedBy: 'photos')]
        #[JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Business $business,
        /**
         * The file name in the directory "app.business_photo_dir".
         */
        #[Column]
        public private(set) string $fileName,
        /**
         * The photo with the lowest position is the cover.
         */
        #[Column]
        public int $position,
    ) {
    }
}
