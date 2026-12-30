<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Business;
use App\Entity\BusinessPhoto;
use App\Enum\BusinessCategory;
use App\Repository\BusinessRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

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
        // The photos and the temporary files of UX Upload.
        new Filesystem()->remove(\dirname(__DIR__, 2).'/var/test-uploads');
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
        $this->save('/en/editor/businesses/new', [
            'business[name]' => 'Test Café Ñandú',
            'business[category]' => 'restaurant',
            'business[description]' => 'Café y ceviche',
            'business[latitude]' => '0.868900',
            'business[longitude]' => '-79.846400',
            'business[whatsapp]' => '+593 99 123 4567',
            'business[published]' => '1',
        ], 2);
        self::assertResponseRedirects('/en/editor/businesses');

        $business = $this->reload('test-cafe-nandu');
        self::assertSame(BusinessCategory::RESTAURANT, $business->category);
        self::assertSame(-79.8464, $business->longitude);
        self::assertTrue($business->published);
        $files = $this->getFileNames($business);
        self::assertCount(2, $files);
        $this->assertStoredFiles($files);

        // The slug stays the same.
        $this->client->request('GET', \sprintf('/en/editor/businesses/%d/edit', $business->id));
        $this->client->submitForm('Save', [
            'business[name]' => 'Test Renamed',
        ]);
        self::assertResponseRedirects('/en/editor/businesses');

        $business = $this->reload('test-cafe-nandu');
        self::assertSame('Test Renamed', $business->name);
        self::assertSame($files, $this->getFileNames($business));

        $this->client->request('GET', \sprintf('/en/editor/businesses/%d/edit', $business->id));
        $this->client->submitForm('Delete');
        self::assertResponseRedirects('/en/editor/businesses');
        self::assertNull($this->businesses->findOneBy(['slug' => 'test-cafe-nandu']));
        $this->assertStoredFiles([]);
    }

    public function testPhotosAreReorderedRemovedAndAddedInOneRequest(): void
    {
        $this->createBusiness(photos: 3);
        $business = $this->reload('test');
        [$first, $second, $third] = $business->photos->toArray();

        $this->save(\sprintf('/en/editor/businesses/%d/edit', $business->id), [
            \sprintf('business[photos][%d][position]', $first->id) => '1',
            \sprintf('business[photos][%d][remove]', $second->id) => '1',
            \sprintf('business[photos][%d][position]', $third->id) => '0',
        ], 1);
        self::assertResponseRedirects('/en/editor/businesses');

        $business = $this->reload('test');
        $files = $this->getFileNames($business);
        self::assertCount(3, $files);
        self::assertSame([$third->fileName, $first->fileName], \array_slice($files, 0, 2));
        self::assertSame($third->fileName, $business->getCover()?->fileName);
        $this->assertStoredFiles($files);
    }

    public function testUploadedPhotosAreKeptAfterAnInvalidField(): void
    {
        $this->createBusiness(['business[name]' => ''], 2);
        self::assertResponseStatusCodeSame(422);

        $crawler = $this->client->getCrawler();
        $form = $crawler->selectButton('Save')->form(['business[name]' => 'Test']);
        $values = $form->getPhpValues();
        self::assertIsArray($values['business']);
        // JavaScript enables this field and submits it instead of the files.
        $values['business']['photoFiles'] = $crawler->filter('#business_photoFiles_token')->attr('value');
        $this->client->request('POST', $form->getUri(), $values);

        self::assertResponseRedirects('/en/editor/businesses');
        $files = $this->getFileNames($this->reload('test'));
        self::assertCount(2, $files);
        $this->assertStoredFiles($files);
    }

    public function testOnlyEditorsCanUpload(): void
    {
        $this->client->request('POST', '/_ux/upload');
        self::assertResponseStatusCodeSame(403, 'An editor needs the CSRF token.');
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $this->login('user');
        $this->client->request('POST', '/_ux/upload');
        self::assertResponseStatusCodeSame(403);
        self::assertStringNotContainsString('application/json', (string) $this->client->getResponse()->headers->get('Content-Type'));
    }

    public function testPhotoOfAnotherBusinessCannotBeRemoved(): void
    {
        $this->createBusiness(photos: 1);
        $this->createBusiness();
        $photo = $this->reload('test')->getCover();
        self::assertNotNull($photo);
        self::assertNotNull($photo->id);

        $crawler = $this->client->request('GET', \sprintf('/en/editor/businesses/%d/edit', $this->reload('test-2')->id));
        $form = $crawler->selectButton('Save')->form();
        $values = $form->getPhpValues();
        self::assertIsArray($values['business']);
        $values['business']['photos'] = [$photo->id => ['position' => '0', 'remove' => '1']];
        $this->client->request('POST', $form->getUri(), $values);

        self::assertResponseStatusCodeSame(422);
        $this->assertStoredFiles([$photo->fileName]);
    }

    public function testPublicPagesShowThePhotos(): void
    {
        $this->createBusiness(['business[published]' => '1'], 2);
        [$cover, $other] = $this->getFileNames($this->reload('test'));

        $this->client->request('GET', '/en/business/test');
        self::assertSelectorCount(2, '.carousel-item');
        self::assertSelectorExists(\sprintf('.carousel-item.active img[src$="%s"]', $cover));

        $this->client->request('GET', '/en/businesses/bar');
        self::assertSelectorCount(1, 'article img');
        self::assertSelectorExists(\sprintf('article img[src$="%s"]', $cover));
        self::assertSelectorNotExists(\sprintf('img[src$="%s"]', $other));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function deliveryAdProvider(): iterable
    {
        yield 'English' => ['en', 'Order on WhatsApp'];
        yield 'German' => ['de', 'Auf WhatsApp bestellen'];
        yield 'Spanish' => ['es', 'Pedir por WhatsApp'];
    }

    #[DataProvider('deliveryAdProvider')]
    public function testBusinessPageShowsTheDeliveryAd(string $locale, string $button): void
    {
        $this->createBusiness(['business[published]' => '1']);

        $this->client->request('GET', \sprintf('/%s/business/test', $locale));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.delivery-ad .btn', $button);
        self::assertSelectorTextNotContains('.delivery-ad', 'delivery.');
        // The message to the driver is always Spanish and names the business.
        $link = $this->client->getCrawler()->filter('.delivery-ad a')->attr('href');
        self::assertSame('https://wa.me/593979828503?text=Hola%2C%20quiero%20hacer%20un%20pedido%20de%20Test.', $link);
    }

    public function testSameNameGetsAnotherSlug(): void
    {
        $this->createBusiness();
        $this->createBusiness();

        self::assertNotNull($this->businesses->findOneBy(['slug' => 'test']));
        self::assertNotNull($this->businesses->findOneBy(['slug' => 'test-2']));
    }

    /**
     * @return iterable<string, array{array<string, string|list<string>>, string}>
     */
    public static function invalidDataProvider(): iterable
    {
        yield 'No name' => [['business[name]' => ''], 'This value should not be blank.'];
        yield 'No description' => [['business[description]' => ''], 'This value should not be blank.'];
        yield 'WhatsApp without country code' => [['business[whatsapp]' => '0991234567'], 'with its country code'];
        yield 'Latitude only' => [['business[latitude]' => '0.8'], 'both latitude and longitude'];
        yield 'Script as website' => [['business[website]' => 'javascript:alert(1)'], 'This value is not a valid URL.'];
        yield 'Text file as photo' => [['business[photoFiles]' => [__FILE__]], 'MIME type "text/x-php" is not allowed'];
    }

    /**
     * @param array<string, string|list<string>> $values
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
            'business[description]' => 'Un bar',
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
        // Without this, Doctrine returns the objects of the last request instead of the stored data.
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        /** @var BusinessRepository $businesses */
        $businesses = self::getContainer()->get(BusinessRepository::class);
        $business = $businesses->findOneBy(['slug' => $slug]);
        self::assertNotNull($business);

        return $business;
    }

    /**
     * @param array<string, string|list<string>> $values
     */
    private function createBusiness(array $values = [], int $photos = 0): void
    {
        $this->save('/en/editor/businesses/new', $values + [
            'business[name]' => 'Test',
            'business[category]' => 'bar',
            'business[description]' => 'Un bar',
        ], $photos);
    }

    /**
     * @param array<string, string|list<string>> $values
     */
    private function save(string $uri, array $values, int $photos = 0): void
    {
        $form = $this->client->request('GET', $uri)->selectButton('Save')->form($values);
        $uploads = [];

        // The crawler fills only one file into a field for several files.
        for ($i = 0; $i < $photos; ++$i) {
            $uploads[] = $this->createPhoto();
        }

        $files = \array_replace_recursive($form->getPhpFiles(), ['business' => ['photoFiles' => $uploads]]);

        $this->client->request('POST', $form->getUri(), $form->getPhpValues(), $files);
    }

    /**
     * @return list<string>
     */
    private function getFileNames(Business $business): array
    {
        return \array_values($business->photos->map(static fn (BusinessPhoto $photo): string => $photo->fileName)->toArray());
    }

    /**
     * @param list<string> $expected
     */
    private function assertStoredFiles(array $expected): void
    {
        $files = \glob($this->photoDir.'/*');
        self::assertIsArray($files);
        self::assertEqualsCanonicalizing($expected, \array_map(\basename(...), $files));
    }

    private function createPhoto(): UploadedFile
    {
        // The application moves the uploaded file, so it gets a copy.
        $filesystem = new Filesystem();
        $path = $filesystem->tempnam(\sys_get_temp_dir(), 'photo');
        $filesystem->copy(__DIR__.'/../../assets/images/webcam.jpg', $path, true);

        return new UploadedFile($path, 'webcam.jpg', test: true);
    }
}
