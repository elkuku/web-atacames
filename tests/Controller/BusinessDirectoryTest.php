<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The public pages. The businesses are created by the fixtures.
 */
class BusinessDirectoryTest extends WebTestCase
{
    public function testListsOnlyPublishedBusinesses(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en/businesses');

        self::assertResponseIsSuccessful();
        self::assertAnySelectorTextContains('article h2', 'Restaurante de Ejemplo');
        self::assertAnySelectorTextContains('article h2', 'Hotel de Ejemplo');
        self::assertSelectorTextNotContains('main', 'Borrador de Ejemplo');
    }

    public function testFiltersByCategoryAndKeepsTheFilterInTheLanguageSwitcher(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/es/businesses/hotel');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'article');
        self::assertSelectorTextContains('article h2', 'Hotel de Ejemplo');
        self::assertSame(
            ['/en/businesses/hotel', '/de/businesses/hotel', '/es/businesses/hotel'],
            $crawler->filter('.language-switcher a')->extract(['href']),
        );
    }

    public function testUnknownCategoryIsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en/businesses/unknown');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function localeProvider(): iterable
    {
        yield 'English' => ['en', 'A made-up restaurant', 'Opening hours'];
        yield 'German' => ['de', 'Ein erfundenes Restaurant', 'Öffnungszeiten'];
        yield 'Spanish' => ['es', 'Un restaurante inventado', 'Horario de atención'];
    }

    #[DataProvider('localeProvider')]
    public function testBusinessPageIsTranslated(string $locale, string $description, string $label): void
    {
        $client = static::createClient();
        $client->request('GET', \sprintf('/%s/business/restaurante-de-ejemplo', $locale));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1.section-title', 'Restaurante de Ejemplo');
        self::assertSelectorTextContains('.business-text', $description);
        self::assertSelectorTextContains('dl', $label);
        self::assertSelectorExists('a[href="https://wa.me/593990000000"]');
        self::assertSelectorExists('a[href$="query=0.8689,-79.8464"]');
    }

    public function testDraftIsVisibleToEditorsOnly(): void
    {
        $client = static::createClient();
        $client->request('GET', '/en/business/borrador-de-ejemplo');
        self::assertResponseStatusCodeSame(404);

        /** @var UserRepository $repository */
        $repository = static::getContainer()->get(UserRepository::class);
        $editor = $repository->findOneBy(['identifier' => 'editor']);
        self::assertNotNull($editor);
        $client->loginUser($editor);

        $client->request('GET', '/en/business/borrador-de-ejemplo');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.alert-warning');
    }
}
