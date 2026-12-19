<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\LunchMenu;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LunchMenu>
 */
class LunchMenuRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LunchMenu::class);
    }

    /**
     * @return LunchMenu[]
     */
    public function findPublished(): array
    {
        return $this->findBy(['published' => true], ['restaurant' => 'ASC']);
    }
}
