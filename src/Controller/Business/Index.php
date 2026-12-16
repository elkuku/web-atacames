<?php

declare(strict_types=1);

namespace App\Controller\Business;

use App\Controller\BaseController;
use App\Enum\UserRole;
use App\Repository\BusinessRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(
    '/{_locale}/editor/businesses',
    name: 'app_business_index',
    requirements: ['_locale' => '%app.locales%'],
    methods: ['GET'],
)]
#[IsGranted(UserRole::EDITOR->value)]
final class Index extends BaseController
{
    public function __invoke(BusinessRepository $businessRepository): Response
    {
        return $this->render('business/index.html.twig', [
            'businesses' => $businessRepository->findBy([], ['name' => 'ASC']),
        ]);
    }
}
