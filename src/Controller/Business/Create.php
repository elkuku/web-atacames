<?php

declare(strict_types=1);

namespace App\Controller\Business;

use App\Controller\BaseController;
use App\Entity\Business;
use App\Enum\UserRole;
use App\Form\BusinessType;
use App\Repository\BusinessRepository;
use App\Service\BusinessPhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(
    '/{_locale}/editor/businesses/new',
    name: 'app_business_new',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET', 'POST'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Create extends BaseController
{
    public function __invoke(
        Request $request,
        EntityManagerInterface $entityManager,
        BusinessRepository $businessRepository,
        BusinessPhotoStorage $photoStorage,
        SluggerInterface $slugger,
        TranslatorInterface $translator,
    ): Response {
        $business = new Business();
        $form = $this->createForm(BusinessType::class, $business);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // A name without letters or digits gives an empty slug.
            $slug = $slugger->slug($business->name)->lower()->toString();
            $business->slug = $businessRepository->getAvailableSlug('' === $slug ? 'business' : $slug);

            /** @var UploadedFile[] $files */
            $files = $form->get('photoFiles')->getData();
            foreach ($files as $file) {
                $photoStorage->add($business, $file);
            }

            $entityManager->persist($business);
            $entityManager->flush();

            $this->addFlash('success', $translator->trans('business.editor.created'));

            return $this->redirectToRoute('app_business_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('business/new.html.twig', [
            'form' => $form,
        ]);
    }
}
