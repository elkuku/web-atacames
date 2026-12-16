<?php

declare(strict_types=1);

namespace App\Controller\Business;

use App\Controller\BaseController;
use App\Entity\Business;
use App\Enum\UserRole;
use App\Service\BusinessPhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(
    '/{_locale}/editor/businesses/{id}',
    name: 'app_business_delete',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Delete extends BaseController
{
    public function __invoke(
        Request $request,
        Business $business,
        EntityManagerInterface $entityManager,
        BusinessPhotoStorage $photoStorage,
        TranslatorInterface $translator,
    ): Response {
        if ($this->isCsrfTokenValid('delete'.$business->id, $request->getPayload()->getString('_token'))) {
            $photoStorage->remove($business);
            $entityManager->remove($business);
            $entityManager->flush();

            $this->addFlash('success', $translator->trans('business.editor.deleted'));
        }

        return $this->redirectToRoute('app_business_index', [], Response::HTTP_SEE_OTHER);
    }
}
