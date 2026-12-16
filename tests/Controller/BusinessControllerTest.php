<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Business;
use App\Enum\BusinessCategory;
use App\Repository\BusinessRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The pages where editors maintain the directory.
 */
class BusinessControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    private BusinessRepository $businesses;

    private string $photoDir;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        /** @var BusinessRepository $businesses */
        $businesses = self::getContainer()->get(BusinessRepository::class);
        $this->businesses = $businesses;

        /** @var string $photoDir */
        $photoDir = self::getContainer()->getParameter('app.business_photo_dir');
        $this->photoDir = $photoDir;

        $this->login('editor');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->photoDir);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery("DELETE FROM App\Entity\Business b WHERE b.name LIKE 'Test%'")->execute();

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

        foreach (['/en/editor/businesses', '/en/editor/businesses/new', '/en/editor/businesses/'.$this->fixture()->id.'/edit'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseStatusCodeSame($statusCode);
        }
    }

    public function testEditorCannotManageUsers(): void
    {
        $this->client->request('GET', '/user');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/en');
        self::assertSelectorExists('nav a[href="/en/editor/businesses"]');
        self::assertSelectorNotExists('nav a[href="/user"]');
    }

    public function testUserCannotDelete(): void
    {
        $id = $this->fixture()->id;
        $this->login('user');

        $this->client->request('POST', '/en/editor/businesses/'.$id);

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteNeedsACsrfToken(): void
    {
        $this->client->request('POST', '/en/editor/businesses/'.$this->fixture()->id);

        self::assertResponseRedirects('/en/editor/businesses');
        self::assertNotNull($this->businesses->findOneBy(['slug' => 'restaurante-de-ejemplo']));
    }

    public function testCreateEditAndDelete(): void
    {
        $this->client->request('GET', '/en/editor/businesses/new');
        $this->client->submitForm('Save', [
            'business[name]' => 'Test Café Ñandú',
            'business[category]' => 'restaurant',
            'business[descriptionEs]' => 'Café y ceviche',
            'business[latitude]' => '0.868900',
            'business[longitude]' => '-79.846400',
            'business[whatsapp]' => '+593 99 123 4567',
            'business[photoFile]' => $this->createPhoto(),
            'business[published]' => '1',
        ]);
        self::assertResponseRedirects('/en/editor/businesses');

        $business = $this->reload('test-cafe-nandu');
        self::assertSame(BusinessCategory::RESTAURANT, $business->category);
        self::assertSame(-79.8464, $business->longitude);
        self::assertTrue($business->published);
        self::assertNotNull($business->photo);
        self::assertFileExists($this->photoDir.'/'.$business->photo);

        // The slug stays the same, and the photo is removed with its file.
        $this->client->request('GET', \sprintf('/en/editor/businesses/%d/edit', $business->id));
        $this->client->submitForm('Save', [
            'business[name]' => 'Test Renamed',
            'business[removePhoto]' => '1',
        ]);
        self::assertResponseRedirects('/en/editor/businesses');
        self::assertFileDoesNotExist($this->photoDir.'/'.$business->photo);

        $business = $this->reload('test-cafe-nandu');
        self::assertSame('Test Renamed', $business->name);
        self::assertNull($business->photo);

        $this->client->request('GET', \sprintf('/en/editor/businesses/%d/edit', $business->id));
        $this->client->submitForm('Delete');
        self::assertResponseRedirects('/en/editor/businesses');
        self::assertNull($this->businesses->findOneBy(['slug' => 'test-cafe-nandu']));
    }

    public function testNewPhotoReplacesTheOldFile(): void
    {
        $this->createBusiness(['business[photoFile]' => $this->createPhoto()]);
        $business = $this->reload('test');
        $oldPhoto = $business->photo;

        $this->client->request('GET', \sprintf('/en/editor/businesses/%d/edit', $business->id));
        $this->client->submitForm('Save', ['business[photoFile]' => $this->createPhoto()]);
        self::assertResponseRedirects('/en/editor/businesses');

        self::assertFileDoesNotExist($this->photoDir.'/'.$oldPhoto);
        self::assertFileExists($this->photoDir.'/'.$this->reload('test')->photo);
    }

    public function testSameNameGetsAnotherSlug(): void
    {
        $this->createBusiness();
        $this->createBusiness();

        self::assertNotNull($this->businesses->findOneBy(['slug' => 'test']));
        self::assertNotNull($this->businesses->findOneBy(['slug' => 'test-2']));
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidDataProvider(): iterable
    {
        yield 'No name' => [['business[name]' => ''], 'This value should not be blank.'];
        yield 'No description' => [['business[descriptionEs]' => ''], 'This value should not be blank.'];
        yield 'WhatsApp without country code' => [['business[whatsapp]' => '0991234567'], 'with its country code'];
        yield 'Latitude only' => [['business[latitude]' => '0.8'], 'both latitude and longitude'];
        yield 'Script as website' => [['business[website]' => 'javascript:alert(1)'], 'This value is not a valid URL.'];
        yield 'Text file as photo' => [['business[photoFile]' => __FILE__], 'The mime type of the file is invalid'];
    }

    /**
     * @param array<string, string> $values
     */
    #[DataProvider('invalidDataProvider')]
    public function testInvalidDataIsRejected(array $values, string $message): void
    {
        $this->createBusiness($values);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="business"]', $message);
    }

    /**
     * @return iterable<string, array{string, string, string, string, string, string}>
     */
    public static function localeProvider(): iterable
    {
        yield 'English' => ['en', 'New business', 'Opening hours', 'Save', 'This value should not be blank.', 'with its country code'];
        yield 'German' => ['de', 'Neuer Betrieb', 'Öffnungszeiten', 'Speichern', 'Dieser Wert sollte nicht leer sein.', 'mit Landesvorwahl'];
        yield 'Spanish' => ['es', 'Nuevo negocio', 'Horario de atención', 'Guardar', 'Este valor no debería estar vacío.', 'con el código del país'];
    }

    #[DataProvider('localeProvider')]
    public function testPagesAreTranslated(
        string $locale,
        string $title,
        string $label,
        string $button,
        string $blankMessage,
        string $whatsappMessage,
    ): void {
        $this->client->request('GET', \sprintf('/%s/editor/businesses/new', $locale));

        self::assertResponseIsSuccessful();
        self::assertPageTitleSame($title);
        self::assertSelectorTextContains('form[name="business"]', $label);
        // A missing translation shows its key.
        self::assertSelectorTextNotContains('main', 'business.');

        $this->client->submitForm($button, ['business[whatsapp]' => '0991234567']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form[name="business"]', $blankMessage);
        self::assertSelectorTextContains('form[name="business"]', $whatsappMessage);

        foreach (['', \sprintf('/%d/edit', $this->fixture()->id)] as $path) {
            $this->client->request('GET', \sprintf('/%s/editor/businesses%s', $locale, $path));
            self::assertResponseIsSuccessful();
            self::assertSelectorTextNotContains('body', 'business.');
        }
    }

    /**
     * Map services show coordinates with a point, German and Spanish use a comma.
     */
    #[DataProvider('decimalSeparatorProvider')]
    public function testCoordinatesWithPointOrComma(string $latitude, string $longitude): void
    {
        $this->client->request('GET', '/es/editor/businesses/new');
        $this->client->submitForm('Guardar', [
            'business[name]' => 'Test',
            'business[category]' => 'bar',
            'business[descriptionEs]' => 'Un bar',
            'business[latitude]' => $latitude,
            'business[longitude]' => $longitude,
        ]);

        self::assertResponseRedirects('/es/editor/businesses');
        $business = $this->reload('test');
        self::assertSame(0.8689, $business->latitude);
        self::assertSame(-79.8464, $business->longitude);

        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'El negocio ha sido creado.');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function decimalSeparatorProvider(): iterable
    {
        yield 'Point' => ['0.8689', '-79.8464'];
        yield 'Comma' => ['0,8689', '-79,8464'];
    }

    private function login(string $identifier): void
    {
        /** @var UserRepository $users */
        $users = self::getContainer()->get(UserRepository::class);
        $user = $users->findOneBy(['identifier' => $identifier]);
        self::assertNotNull($user);
        $this->client->loginUser($user);
    }

    private function fixture(): Business
    {
        return $this->reload('restaurante-de-ejemplo');
    }

    private function reload(string $slug): Business
    {
        /** @var BusinessRepository $businesses */
        $businesses = self::getContainer()->get(BusinessRepository::class);
        $business = $businesses->findOneBy(['slug' => $slug]);
        self::assertNotNull($business);

        return $business;
    }

    /**
     * @param array<string, string> $values
     */
    private function createBusiness(array $values = []): void
    {
        $this->client->request('GET', '/en/editor/businesses/new');
        $this->client->submitForm('Save', $values + [
            'business[name]' => 'Test',
            'business[category]' => 'bar',
            'business[descriptionEs]' => 'Un bar',
        ]);
    }

    private function createPhoto(): string
    {
        return __DIR__.'/../../assets/images/webcam.jpg';
    }
}
