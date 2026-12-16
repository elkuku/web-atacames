<?php

declare(strict_types=1);

namespace App\Controller\Business;

use App\Controller\BaseController;
use App\Entity\Business;
use App\Enum\UserRole;
use App\Form\BusinessType;
use App\Service\BusinessPhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(
    '/{_locale}/editor/businesses/{id}/edit',
    name: 'app_business_edit',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET', 'POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Update extends BaseController
{
    public function __invoke(
        Request $request,
        Business $business,
        EntityManagerInterface $entityManager,
        BusinessPhotoStorage $photoStorage,
        TranslatorInterface $translator,
    ): Response {
        $form = $this->createForm(BusinessType::class, $business, [
            'has_photo' => null !== $business->photo,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photoFile')->getData();
            if ($photo instanceof UploadedFile) {
                $photoStorage->replace($business, $photo);
            } elseif ($form->has('removePhoto') && true === $form->get('removePhoto')->getData()) {
                $photoStorage->remove($business);
            }

            $entityManager->flush();

            $this->addFlash('success', $translator->trans('business.editor.updated'));

            return $this->redirectToRoute('app_business_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('business/edit.html.twig', [
            'business' => $business,
            'form' => $form,
        ]);
    }
}
