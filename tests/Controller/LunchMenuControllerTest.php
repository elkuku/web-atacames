<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\LunchMenu;
use App\Repository\LunchMenuRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * The Almuerzos page and the pages where editors maintain it.
 */
class LunchMenuControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    private KernelBrowser $client;

    private string $imageDir;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        /** @var string $imageDir */
        $imageDir = self::getContainer()->getParameter('app.lunch_menu_dir');
        $this->imageDir = $imageDir;

        $this->login('editor');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove(\dirname(__DIR__, 2).'/var/test-uploads');
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery("DELETE FROM App\Entity\LunchMenu m WHERE m.restaurant LIKE 'Test%'")->execute();
        $entityManager->createQuery('UPDATE '.LunchMenu::class.' m SET m.published = true')->execute();

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function accessProvider(): iterable
    {
        yield 'User' => ['user', 403];
        yield 'Editor' => ['editor', 200];
        yield 'Administrator' => ['admin', 200];
    }

    #[DataProvider('accessProvider')]
    public function testAccessByRole(string $identifier, int $statusCode): void
    {
        $this->login($identifier);

        foreach (['/en/editor/almuerzos', '/en/editor/almuerzos/new', '/en/editor/almuerzos/'.$this->reload('Restaurante de Ejemplo')->id.'/edit'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseStatusCodeSame($statusCode);
        }
    }

    public function testHomePageLinksToTheMenus(): void
    {
        $this->client->request('GET', '/es');

        self::assertSelectorTextContains('.beach-buttons a[href="/es/almuerzos"]', 'Almuerzos');
        self::assertSelectorTextContains('.beach-buttons a[href="/es/businesses"]', 'Negocios');
        self::assertSelectorExists('nav a[href="/es/almuerzos"]');
    }

    public function testLinksAreHiddenWithoutAVisibleMenu(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('UPDATE '.LunchMenu::class.' m SET m.published = false')->execute();

        $this->client->request('GET', '/es');

        self::assertSelectorNotExists('a[href="/es/almuerzos"]');
        // Without menus, the page has only the ad at the top.
        $this->client->request('GET', '/es/almuerzos');
        self::assertSelectorCount(1, '.delivery-ad');
        $this->client->request('GET', '/es');
        self::assertSelectorCount(1, '.beach-buttons a');
        // Editors still reach the admin pages.
        self::assertSelectorExists('a[href="/es/editor/almuerzos"]');
    }

    public function testPublicPageShowsOnlyThePicturesOfVisibleMenus(): void
    {
        $this->save('/en/editor/almuerzos/new', ['lunch_menu[restaurant]' => 'Test Visible']);
        $this->save('/en/editor/almuerzos/new', ['lunch_menu[restaurant]' => 'Test Hidden', 'lunch_menu[published]' => false]);
        $visible = $this->reload('Test Visible');
        $hidden = $this->reload('Test Hidden');
        self::assertFalse($hidden->published);

        $this->client->request('GET', '/en/almuerzos');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists(\sprintf('.lunch-gallery img[src$="%s"][alt="Test Visible"]', $visible->fileName));
        self::assertSelectorNotExists(\sprintf('img[src$="%s"]', $hidden->fileName));
        // Only the pictures: the names are in the alternative text, not on the page.
        self::assertSelectorTextNotContains('main', 'Test Visible');
    }

    public function testPublicPageShowsTheDeliveryAd(): void
    {
        $this->client->request('GET', '/de/almuerzos');

        // Above and below the menus.
        self::assertSelectorCount(2, '.delivery-ad');
        self::assertSelectorExists('.lunch-gallery + div .delivery-ad');
        self::assertSelectorTextContains('.delivery-ad .btn', 'Auf WhatsApp bestellen');
        // The message to the driver is always Spanish.
        $link = $this->client->getCrawler()->filter('.delivery-ad a')->attr('href');
        self::assertSame('https://wa.me/593979828503?text=Hola%2C%20quiero%20pedir%20un%20almuerzo.', $link);
    }

    public function testCreateReplaceAndDelete(): void
    {
        $this->save('/en/editor/almuerzos/new', ['lunch_menu[restaurant]' => 'Test Café']);
        self::assertResponseRedirects('/en/editor/almuerzos');

        $menu = $this->reload('Test Café');
        self::assertTrue($menu->published);
        $first = $menu->fileName;
        self::assertFileExists($this->imageDir.'/'.$first);

        // Without a new picture, the menu keeps its picture.
        $this->save(\sprintf('/en/editor/almuerzos/%d/edit', $menu->id), ['lunch_menu[restaurant]' => 'Test Renamed'], false);
        self::assertResponseRedirects('/en/editor/almuerzos');
        $menu = $this->reload('Test Renamed');
        self::assertSame($first, $menu->fileName);

        // A new picture replaces the old file.
        $this->save(\sprintf('/en/editor/almuerzos/%d/edit', $menu->id), []);
        $menu = $this->reload('Test Renamed');
        self::assertNotSame($first, $menu->fileName);
        self::assertFileDoesNotExist($this->imageDir.'/'.$first);
        self::assertFileExists($this->imageDir.'/'.$menu->fileName);

        $this->client->request('GET', \sprintf('/en/editor/almuerzos/%d/edit', $menu->id));
        $this->client->submitForm('Delete');
        self::assertResponseRedirects('/en/editor/almuerzos');
        self::assertNull($this->menus()->findOneBy(['restaurant' => 'Test Renamed']));
        self::assertFileDoesNotExist($this->imageDir.'/'.$menu->fileName);
    }

    public function testBadgeShowsAndHidesTheMenu(): void
    {
        $action = \sprintf('/en/editor/almuerzos/%d/toggle', $this->reload('Restaurante de Ejemplo')->id);

        $crawler = $this->client->request('GET', '/en/editor/almuerzos');
        self::assertSelectorTextContains(\sprintf('form[action="%s"] button', $action), 'Visible');
        $this->client->submit($crawler->filter(\sprintf('form[action="%s"]', $action))->form());
        self::assertResponseRedirects('/en/editor/almuerzos');
        self::assertFalse($this->reload('Restaurante de Ejemplo')->published);

        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains(\sprintf('form[action="%s"] button', $action), 'Hidden');
        $this->client->submit($crawler->filter(\sprintf('form[action="%s"]', $action))->form());
        self::assertTrue($this->reload('Restaurante de Ejemplo')->published);
    }

    public function testToggleNeedsACsrfToken(): void
    {
        $this->client->request('POST', \sprintf('/en/editor/almuerzos/%d/toggle', $this->reload('Restaurante de Ejemplo')->id));

        self::assertResponseRedirects('/en/editor/almuerzos');
        self::assertTrue($this->reload('Restaurante de Ejemplo')->published);
    }

    public function testUserCannotToggle(): void
    {
        $id = $this->reload('Restaurante de Ejemplo')->id;
        $this->login('user');

        $this->client->request('POST', \sprintf('/en/editor/almuerzos/%d/toggle', $id));

        self::assertResponseStatusCodeSame(403);
    }

    public function testListShowsWhenTheMenuWasLastSaved(): void
    {
        $id = $this->reload('Restaurante de Ejemplo')->id;
        $row = \sprintf('tr:has(form[action="/en/editor/almuerzos/%d/toggle"])', $id);

        // Stored in UTC, shown in the time of Atacames (UTC-5).
        self::mockTime('2026-03-04 17:30:00 UTC');
        $this->save(\sprintf('/en/editor/almuerzos/%d/edit', $id), [], false);
        $this->client->request('GET', '/en/editor/almuerzos');
        self::assertSelectorTextContains($row, '04/03/2026 12:30');
        self::assertSelectorExists($row.' .text-warning');

        // Showing or hiding the menu is not an update.
        self::mockTime('2026-03-05 10:00:00 UTC');
        $crawler = $this->client->request('GET', '/en/editor/almuerzos');
        $this->client->submit($crawler->filter($row.' form')->form());
        self::assertEquals(new \DateTimeImmutable('2026-03-04 17:30:00 UTC'), $this->reload('Restaurante de Ejemplo')->updatedAt);
    }

    public function testMenuSavedTodayIsMarkedAsCurrent(): void
    {
        $this->save('/en/editor/almuerzos/new', ['lunch_menu[restaurant]' => 'Test Today']);
        $id = $this->reload('Test Today')->id;

        $this->client->request('GET', '/en/editor/almuerzos');

        self::assertSelectorTextContains(\sprintf('tr:has(form[action="/en/editor/almuerzos/%d/toggle"]) .text-success', $id), 'Today, ');
    }

    public function testDeleteNeedsACsrfToken(): void
    {
        $this->client->request('POST', '/en/editor/almuerzos/'.$this->reload('Restaurante de Ejemplo')->id);

        self::assertResponseRedirects('/en/editor/almuerzos');
        self::assertNotNull($this->menus()->findOneBy(['restaurant' => 'Restaurante de Ejemplo']));
    }

    /**
     * @return iterable<string, array{array<string, string>, bool, string}>
     */
    public static function invalidDataProvider(): iterable
    {
        yield 'No picture' => [['lunch_menu[restaurant]' => 'Test'], false, 'Add a picture of the menu.'];
        yield 'No restaurant' => [['lunch_menu[restaurant]' => ''], true, 'This value should not be blank.'];
        yield 'Second menu of a restaurant' => [['lunch_menu[restaurant]' => 'Restaurante de Ejemplo'], true, 'This value is already used.'];
    }

    /**
     * @param array<string, string> $values
     */
    #[DataProvider('invalidDataProvider')]
    public function testInvalidDataIsRejected(array $values, bool $withImage, string $message): void
    {
        $this->save('/en/editor/almuerzos/new', $values, $withImage);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="lunch_menu"]', $message);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function localeProvider(): iterable
    {
        yield 'English' => ['en', 'Picture of the menu'];
        yield 'German' => ['de', 'Bild des Menüs'];
        yield 'Spanish' => ['es', 'Foto del menú'];
    }

    #[DataProvider('localeProvider')]
    public function testPagesAreTranslated(string $locale, string $label): void
    {
        $this->client->request('GET', \sprintf('/%s/editor/almuerzos/new', $locale));
        self::assertSelectorTextContains('form[name="lunch_menu"]', $label);

        $paths = ['/almuerzos', '/editor/almuerzos', '/editor/almuerzos/new', \sprintf('/editor/almuerzos/%d/edit', $this->reload('Restaurante de Ejemplo')->id), ''];
        foreach ($paths as $path) {
            $this->client->request('GET', '/'.$locale.$path);
            self::assertResponseIsSuccessful();
            // A missing translation shows its key.
            self::assertSelectorTextNotContains('body', 'lunch_menu.');
        }
    }

    private function login(string $identifier): void
    {
        /** @var UserRepository $users */
        $users = self::getContainer()->get(UserRepository::class);
        $user = $users->findOneBy(['identifier' => $identifier]);
        self::assertNotNull($user);
        $this->client->loginUser($user);
    }

    private function menus(): LunchMenuRepository
    {
        /** @var LunchMenuRepository $menus */
        $menus = self::getContainer()->get(LunchMenuRepository::class);

        return $menus;
    }

    private function reload(string $restaurant): LunchMenu
    {
        // Without this, Doctrine returns the objects of the last request instead of the stored data.
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        $menu = $this->menus()->findOneBy(['restaurant' => $restaurant]);
        self::assertNotNull($menu);

        return $menu;
    }

    /**
     * @param array<string, string|bool> $values
     */
    private function save(string $uri, array $values, bool $withImage = true): void
    {
        $form = $this->client->request('GET', $uri)->selectButton('Save')->form();
        foreach ($values as $name => $value) {
            $field = $form[$name];
            if (\is_string($value)) {
                $form[$name] = $value;
            } elseif ($field instanceof ChoiceFormField) {
                $value ? $field->tick() : $field->untick();
            }
        }

        $files = $form->getPhpFiles();
        if ($withImage) {
            $files = \array_replace_recursive($files, ['lunch_menu' => ['imageFile' => $this->createImage()]]);
        }

        $this->client->request('POST', $form->getUri(), $form->getPhpValues(), $files);
    }

    private function createImage(): UploadedFile
    {
        // The application moves the uploaded file, so it gets a copy.
        $filesystem = new Filesystem();
        $path = $filesystem->tempnam(\sys_get_temp_dir(), 'menu');
        $filesystem->copy(__DIR__.'/../../src/DataFixtures/files/almuerzo-ejemplo.jpg', $path, true);

        return new UploadedFile($path, 'menu.jpg', test: true);
    }
}
