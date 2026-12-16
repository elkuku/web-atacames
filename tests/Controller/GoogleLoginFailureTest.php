<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GoogleLoginFailureTest extends WebTestCase
{
    /**
     * The return address has no language, so the language of the browser is used.
     */
    #[TestWith(['en-US,en;q=0.9', '/en/login', 'An authentication exception occurred.'])]
    #[TestWith(['es-EC,es;q=0.9', '/es/login', 'Ocurrió un error de autenticación.'])]
    public function testFailedLoginRedirectsToTheLoginPage(string $acceptLanguage, string $loginPath, string $message): void
    {
        $client = static::createClient();

        $client->request('POST', '/connect/google/verify', server: ['HTTP_ACCEPT_LANGUAGE' => $acceptLanguage]);

        self::assertResponseRedirects($loginPath);
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-danger[role="alert"]', $message);
    }
}
