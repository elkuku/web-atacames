<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

class ProfileControllerTest extends WebTestCase
{
    protected function tearDown(): void
    {
        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $user = $userRepository->findOneBy(['identifier' => 'user']);
        if (null !== $user) {
            $user->setParams([]);
            $em->flush();
        }

        parent::tearDown();
    }

    public function testProfileRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request(Request::METHOD_GET, '/en/profile');

        self::assertResponseRedirects();
    }

    public function testProfileRendersForAuthenticatedUser(): void
    {
        $client = static::createClient();

        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);

        $client->loginUser($user);
        $client->request(Request::METHOD_GET, '/en/profile');

        self::assertResponseIsSuccessful();
        self::assertPageTitleContains('User profile');
        self::assertSelectorExists('form');
    }

    public function testProfileFormSavesParams(): void
    {
        $client = static::createClient();
        $client->followRedirects();

        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);

        $client->loginUser($user);
        $crawler = $client->request(Request::METHOD_GET, '/en/profile');

        $csrfToken = $crawler->filter('input[name="user_params[_token]"]')->attr('value');

        $client->request(Request::METHOD_POST, '/en/profile', [
            'user_params' => [
                'user_name' => 'test_username',
                '_token' => $csrfToken,
            ],
        ]);

        self::assertResponseIsSuccessful();

        $user = $userRepository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);
        self::assertSame('test_username', $user->getParam('user_name'));
    }

    #[TestWith(['de', 'Benutzerprofil', 'Kennung', 'Deine Daten wurden gespeichert.'])]
    #[TestWith(['es', 'Perfil de usuario', 'Identificador', 'Tus datos han sido guardados.'])]
    public function testIsTranslatedAndKeepsTheLanguage(string $locale, string $title, string $label, string $message): void
    {
        $client = static::createClient();

        /** @var UserRepository $userRepository */
        $userRepository = static::getContainer()->get(UserRepository::class);
        $user = $userRepository->findOneBy(['identifier' => 'user']);
        self::assertNotNull($user);
        $client->loginUser($user);

        $crawler = $client->request(Request::METHOD_GET, \sprintf('/%s/profile', $locale));
        self::assertPageTitleContains($title);
        self::assertSelectorTextContains('main', $label);
        self::assertSelectorTextNotContains('main', 'profile.');

        $client->submit($crawler->filter('form[name="user_params"]')->form(['user_params[user_name]' => 'Test']));
        self::assertResponseRedirects('/'.$locale);
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', $message);
    }
}
