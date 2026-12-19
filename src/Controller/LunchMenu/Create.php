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
    '/{_locale}/editor/almuerzos/new',
    name: 'app_lunch_menu_new',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET', 'POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Create extends BaseController
{
    public function __invoke(
        Request $request,
        EntityManagerInterface $entityManager,
        LunchMenuStorage $storage,
        TranslatorInterface $translator,
        ClockInterface $clock,
    ): Response {
        $menu = new LunchMenu();
        $form = $this->createForm(LunchMenuType::class, $menu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('imageFile')->getData();
            $storage->replace($menu, $file);
            $menu->touch($clock->now());

            $entityManager->persist($menu);
            $entityManager->flush();

            $this->addFlash('success', $translator->trans('lunch_menu.editor.created'));

            return $this->redirectToRoute('app_lunch_menu_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lunch_menu/new.html.twig', [
            'form' => $form,
        ]);
    }
}
