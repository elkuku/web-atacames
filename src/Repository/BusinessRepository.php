<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Business;
use App\Enum\BusinessCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Business>
 */
class BusinessRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Business::class);
    }

    /**
     * @return Business[]
     */
    public function findPublished(?BusinessCategory $category = null): array
    {
        $queryBuilder = $this->createQueryBuilder('b')
            // The directory shows the cover of each business.
            ->leftJoin('b.photos', 'p')
            ->addSelect('p')
            ->where('b.published = true')
            ->orderBy('b.name')
            ->addOrderBy('p.position')
            ->addOrderBy('p.id');

        if ($category instanceof BusinessCategory) {
            $queryBuilder
                ->andWhere('b.category = :category')
                ->setParameter('category', $category);
        }

        /** @var Business[] $businesses */
        $businesses = $queryBuilder->getQuery()->getResult();

        return $businesses;
    }

    /**
     * Returns $base, or $base with a numeric suffix ("-2", "-3", ...) if it is already taken.
     */
    public function getAvailableSlug(string $base): string
    {
        $slug = $base;
        $suffix = 1;

        while (null !== $this->findOneBy(['slug' => $slug])) {
            $slug = $base.'-'.++$suffix;
        }

        return $slug;
    }
}
