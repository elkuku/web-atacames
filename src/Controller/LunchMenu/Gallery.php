<?php

declare(strict_types=1);

namespace App\Controller\LunchMenu;

use App\Controller\BaseController;
use App\Repository\LunchMenuRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The public page: only the pictures of the menus.
 */
#[Route(
    '/{_locale}/almuerzos',
    name: 'app_lunch_menu_gallery',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET'],
)]
final class Gallery extends BaseController
{
    public function __invoke(LunchMenuRepository $lunchMenuRepository): Response
    {
        return $this->render('lunch_menu/gallery.html.twig', [
            'menus' => $lunchMenuRepository->findPublished(),
        ]);
    }
}
