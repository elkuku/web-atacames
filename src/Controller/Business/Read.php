<?php

declare(strict_types=1);

namespace App\Controller\Business;

use App\Controller\BaseController;
use App\Entity\Business;
use App\Enum\UserRole;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The public page of a business.
 */
#[Route(
    '/{_locale}/business/{slug}',
    name: 'app_business_show',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET'],
)]
final class Read extends BaseController
{
    public function __invoke(#[MapEntity(mapping: ['slug' => 'slug'])] Business $business): Response
    {
        // Editors can preview a business before they publish it.
        if (!$business->published && !$this->isGranted(UserRole::EDITOR->value)) {
            throw $this->createNotFoundException();
        }

        return $this->render('business/show.html.twig', [
            'business' => $business,
        ]);
    }
}
