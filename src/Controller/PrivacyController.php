<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Google requires a public privacy policy for "Sign in with Google".
 */
#[Route('/{_locale}/privacy', name: 'app_privacy', requirements: ['_locale' => '%app.locales%'], methods: ['GET'])]
final class PrivacyController extends BaseController
{
    public function __invoke(
        #[Autowire(param: 'app.contact_email')]
        string $contactEmail,
    ): Response {
        return $this->render('default/privacy.html.twig', [
            'contact_email' => $contactEmail,
        ]);
    }
}
