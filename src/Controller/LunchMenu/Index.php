<?php

declare(strict_types=1);

namespace App\Controller\LunchMenu;

use App\Controller\BaseController;
use App\Enum\UserRole;
use App\Repository\LunchMenuRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/{_locale}/editor/almuerzos',
    name: 'app_lunch_menu_index',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Index extends BaseController
{
    public function __invoke(LunchMenuRepository $lunchMenuRepository): Response
    {
        return $this->render('lunch_menu/index.html.twig', [
            'menus' => $lunchMenuRepository->findBy([], ['restaurant' => 'ASC']),
        ]);
    }
}
