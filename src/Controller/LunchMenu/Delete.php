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
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(
    '/{_locale}/editor/almuerzos/{id}',
    name: 'app_lunch_menu_delete',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Delete extends BaseController
{
    public function __invoke(
        Request $request,
        LunchMenu $menu,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        if ($this->isCsrfTokenValid('delete-lunch-menu'.$menu->id, $request->getPayload()->getString('_token'))) {
            $entityManager->remove($menu);
            $entityManager->flush();

            $this->addFlash('success', $translator->trans('lunch_menu.editor.deleted'));
        }

        return $this->redirectToRoute('app_lunch_menu_index', [], Response::HTTP_SEE_OTHER);
    }
}
