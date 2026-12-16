<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LoginPageTest extends WebTestCase
{
    public function testShowsOnlyTheGoogleLoginWhenLoggedOut(): void
    {
        $client = static::createClient();

        $client->request('GET', '/en/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.card h1', 'Sign in');
        self::assertSelectorExists('#g_id_onload[data-login_uri$="/connect/google/verify"]');
        self::assertSelectorNotExists('a[href^="/connect/"]');
    }

    public function testRedirectsToHomepageWhenLoggedIn(): void
    {
        $client = static::createClient();

        /** @var UserRepository $repository */
        $repository = static::getContainer()->get(UserRepository::class);
        $user = $repository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);
        $client->loginUser($user);

        $client->request('GET', '/en/login');

        self::assertResponseRedirects('/en');
    }

    #[TestWith(['de', 'Anmelden', 'Verwende dein Google-Konto.'])]
    #[TestWith(['es', 'Iniciar sesión', 'Usa tu cuenta de Google.'])]
    public function testIsTranslated(string $locale, string $title, string $intro): void
    {
        $client = static::createClient();

        $client->request('GET', \sprintf('/%s/login', $locale));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.card h1', $title);
        self::assertSelectorTextContains('.card', $intro);
    }

    /**
     * The login must keep the language of the page that the visitor wanted to open.
     */
    public function testProtectedPageRedirectsToTheLoginInItsLanguage(): void
    {
        $client = static::createClient();

        $client->request('GET', '/es/profile');

        self::assertResponseRedirects('/es/login');
    }
}
