<?php

declare(strict_types=1);

namespace App\Controller\Business;

use App\Controller\BaseController;
use App\Enum\BusinessCategory;
use App\Repository\BusinessRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;

/**
 * The public directory.
 */
#[Route(
    '/{_locale}/businesses/{category}',
    name: 'app_business_directory',
    requirements: ['_locale' => '%app.locales%', 'category' => new EnumRequirement(BusinessCategory::class)],
    methods: ['GET'],
)]
final class Directory extends BaseController
{
    public function __invoke(BusinessRepository $businessRepository, ?BusinessCategory $category = null): Response
    {
        return $this->render('business/directory.html.twig', [
            'businesses' => $businessRepository->findPublished($category),
            'categories' => BusinessCategory::cases(),
            'current_category' => $category,
        ]);
    }
}
