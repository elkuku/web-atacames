<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Business;
use App\Enum\BusinessCategory;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The tags that WhatsApp, Telegram and other apps read for link previews.
 */
class LinkPreviewTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    protected function tearDown(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery("DELETE FROM App\Entity\Business b WHERE b.slug = 'test-preview'")->execute();

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function pageProvider(): iterable
    {
        yield 'Home' => ['/es', 'Atacames, Ecuador', 'cámara web en vivo', 'og-atacames-'];
        yield 'Almuerzos' => ['/es/almuerzos', 'Almuerzos - Atacames', 'Los almuerzos del día', 'og-almuerzos-'];
        yield 'Directory' => ['/en/businesses', 'Businesses - Atacames', 'Restaurants, hotels', 'og-atacames-'];
        yield 'Business without photo' => ['/es/business/restaurante-de-ejemplo', 'Restaurante de Ejemplo - Atacames', 'Un restaurante inventado', 'og-atacames-'];
        yield 'Page without own description' => ['/de/login', 'Atacames - Anmelden', 'Badeort an der Küste', 'og-atacames-'];
    }

    #[DataProvider('pageProvider')]
    public function testPageHasPreviewTags(string $path, string $title, string $description, string $image): void
    {
        $this->client->request('GET', $path);

        self::assertResponseIsSuccessful();
        self::assertSame($title, $this->meta('property', 'og:title'));
        self::assertStringContainsString($description, $this->meta('name', 'description'));
        self::assertSame($this->meta('name', 'description'), $this->meta('property', 'og:description'));
        self::assertSame('http://localhost'.$path, $this->meta('property', 'og:url'));
        // Apps load the picture themselves, so the address must be absolute.
        self::assertStringStartsWith('http://localhost/assets/images/'.$image, $this->meta('property', 'og:image'));
        self::assertSame('summary_large_image', $this->meta('name', 'twitter:card'));
    }

    public function testLocaleFollowsTheLanguage(): void
    {
        $this->client->request('GET', '/de');
        self::assertSame('de_DE', $this->meta('property', 'og:locale'));

        $this->client->request('GET', '/es');
        self::assertSame('es_EC', $this->meta('property', 'og:locale'));
    }

    public function testBusinessUsesItsCoverAndKeepsSpecialCharacters(): void
    {
        $business = new Business();
        $business->name = 'Bar "El Faro" & Grill';
        $business->slug = 'test-preview';
        $business->category = BusinessCategory::BAR;
        $business->description = \str_repeat('Ceviche <b>fresco</b> ', 20);
        $business->published = true;
        $business->addPhoto('cover.jpg');

        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($business);
        $entityManager->flush();

        $this->client->request('GET', '/es/business/test-preview');

        self::assertSame('Bar "El Faro" & Grill - Atacames', $this->meta('property', 'og:title'));
        self::assertSame('http://localhost/uploads/businesses/cover.jpg', $this->meta('property', 'og:image'));
        $description = $this->meta('name', 'description');
        self::assertStringStartsWith('Ceviche <b>fresco</b>', $description);
        self::assertSame(160, \mb_strlen($description));
    }

    private function meta(string $attribute, string $name): string
    {
        $tag = $this->client->getCrawler()->filter(\sprintf('meta[%s="%s"]', $attribute, $name));
        self::assertCount(1, $tag, $name);

        return (string) $tag->attr('content');
    }
}
