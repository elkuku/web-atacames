<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Form\UserParamsType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(
    '/{_locale}/profile',
    name: 'app_profile',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET', 'POST'],
)]
#[IsGranted(UserRole::USER->value)]
class ProfileController extends BaseController
{
    public function __invoke(
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $user = $this->getUser();
        $form = $this->createForm(UserParamsType::class, $user->getParams());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setParams(\array_map(
                static fn (mixed $value): string => \is_string($value) ? $value : '',
                (array) $form->getData()
            ));

            $entityManager->flush();

            $this->addFlash('success', $translator->trans('profile.saved'));

            return $this->redirectToRoute('app_home');
        }

        return $this->render('default/profile.html.twig', [
            'form' => $form,
        ]);
    }
}
