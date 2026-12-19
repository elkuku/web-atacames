<?php

declare(strict_types=1);

namespace App\Controller\LunchMenu;

use App\Controller\BaseController;
use App\Entity\LunchMenu;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Shows or hides a menu from the editor list.
 */
#[Route(
    '/{_locale}/editor/almuerzos/{id}/toggle',
    name: 'app_lunch_menu_toggle',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class TogglePublished extends BaseController
{
    public function __invoke(
        Request $request,
        LunchMenu $menu,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($this->isCsrfTokenValid('toggle-lunch-menu'.$menu->id, $request->getPayload()->getString('_token'))) {
            $menu->published = !$menu->published;
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_lunch_menu_index', [], Response::HTTP_SEE_OTHER);
    }
}
