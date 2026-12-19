<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LogoutTest extends WebTestCase
{
    public function testLogoutWithGetIsNotAllowed(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $client->request('GET', '/logout');
        self::assertResponseStatusCodeSame(405);

        // A link or a prefetch must not end the session.
        $client->request('GET', '/en/profile');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutWithoutCsrfTokenIsRejected(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $client->request('POST', '/logout');

        // A CSRF-less logout request must not end the session.
        $client->request('GET', '/en/profile');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutFormFromNavBarLogsOut(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $crawler = $client->request('GET', '/en');
        $form = $crawler->filter('button[title="Sign out"]')->form();

        self::assertSame('POST', $form->getMethod());
        self::assertArrayHasKey('_csrf_token', $form->getValues());

        // Simulate a submission from our own site.
        $client->submit($form, serverParameters: ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseRedirects('/');

        // Anonymous users are sent to the login page.
        $client->request('GET', '/en/profile');
        self::assertResponseRedirects('/en/login');
    }

    /**
     * After a form was sent with the double-submit cookie, Symfony refuses CSRF checks without it.
     * The script that sets the cookie is loaded only on pages with a "csrf-protection" controller.
     */
    public function testLogoutFormLoadsTheDoubleSubmitScript(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getUser());

        $crawler = $client->request('GET', '/es/almuerzos');

        self::assertCount(1, $crawler->filter('button[title="Cerrar sesión"] > i.bi-box-arrow-right'));
        self::assertSame(
            'csrf-protection',
            $crawler->filter('button[title="Cerrar sesión"]')->closest('form')?->filter('input[name="_csrf_token"]')->attr('data-controller'),
        );
    }

    public function testLogoutWithoutDoubleSubmitIsRejectedAfterAFormUsedIt(): void
    {
        $client = static::createClient();
        /** @var UserRepository $repository */
        $repository = static::getContainer()->get(UserRepository::class);
        $editor = $repository->findOneBy(['identifier' => 'editor']);
        self::assertNotNull($editor);
        $client->loginUser($editor);

        // Send an editor form the way csrf_protection_controller.js does: a random token in the field and in a cookie.
        $crawler = $client->request('GET', '/es/editor/almuerzos/new');
        $form = $crawler->filter('form.lunch-form')->form();
        $token = \str_repeat('a', 24);
        $form['lunch_menu[_token]'] = $token;
        $client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie('csrf-token_'.$token, 'csrf-token'));
        $client->submit($form, serverParameters: ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseStatusCodeSame(422);

        $client->request('POST', '/logout', ['_csrf_token' => 'csrf-token'], server: ['HTTP_SEC_FETCH_SITE' => 'same-origin']);

        self::assertResponseStatusCodeSame(403);
    }

    private function getUser(): \App\Entity\User
    {
        /** @var UserRepository $repository */
        $repository = static::getContainer()->get(UserRepository::class);

        $user = $repository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);

        return $user;
    }
}
