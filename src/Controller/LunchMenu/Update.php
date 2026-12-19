<?php

declare(strict_types=1);

namespace App\Controller\LunchMenu;

use App\Controller\BaseController;
use App\Entity\LunchMenu;
use App\Enum\UserRole;
use App\Form\LunchMenuType;
use App\Service\LunchMenuStorage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(
    '/{_locale}/editor/almuerzos/{id}/edit',
    name: 'app_lunch_menu_edit',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET', 'POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Update extends BaseController
{
    public function __invoke(
        Request $request,
        LunchMenu $menu,
        EntityManagerInterface $entityManager,
        LunchMenuStorage $storage,
        TranslatorInterface $translator,
        ClockInterface $clock,
    ): Response {
        $form = $this->createForm(LunchMenuType::class, $menu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('imageFile')->getData();
            if ($file instanceof UploadedFile) {
                $storage->replace($menu, $file);
            }
            $menu->touch($clock->now());

            $entityManager->flush();

            $this->addFlash('success', $translator->trans('lunch_menu.editor.updated'));

            return $this->redirectToRoute('app_lunch_menu_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lunch_menu/edit.html.twig', [
            'menu' => $menu,
            'form' => $form,
        ]);
    }
}
