<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Elkuku\SymfonyUtils\Test\ControllerBaseTest;

class ControllerAccessTest extends ControllerBaseTest
{
    #[\Override]
    protected string $controllerRoot = __DIR__.'/../../src/Controller';

    /**
     * @var array<int, string>
     */
    #[\Override]
    protected array $ignoredFiles
        = [
            '.gitignore',
            'BaseController.php',
        ];

    /**
     * @var array<string, array<string, array<string, int|string>>>
     */
    #[\Override]
    protected array $exceptions
        = [
            // Redirects to the home page in the browser's language.
            'app_default' => [
                'statusCodes' => ['GET' => 302],
            ],
            'app_home' => [
                'statusCodes' => ['GET' => 200],
                'params' => ['{_locale}' => 'en'],
            ],
            'app_privacy' => [
                'statusCodes' => ['GET' => 200],
                'params' => ['{_locale}' => 'en'],
            ],
            'app_business_directory' => [
                'statusCodes' => ['GET' => 200],
                'params' => ['{_locale}' => 'en', '{category}' => 'restaurant'],
            ],
            'app_business_index' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_business_new' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_business_edit' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_business_delete' => [
                'params' => ['{_locale}' => 'en'],
            ],
            // The slug is created by the fixtures.
            'app_business_show' => [
                'statusCodes' => ['GET' => 200],
                'params' => ['{_locale}' => 'en', '{slug}' => 'restaurante-de-ejemplo'],
            ],
            'app_lunch_menu_gallery' => [
                'statusCodes' => ['GET' => 200],
                'params' => ['{_locale}' => 'en'],
            ],
            'app_lunch_menu_index' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_lunch_menu_new' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_lunch_menu_edit' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_lunch_menu_toggle' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_lunch_menu_delete' => [
                'params' => ['{_locale}' => 'en'],
            ],
            'app_login' => [
                'statusCodes' => ['GET' => 200],
                'params' => ['{_locale}' => 'en'],
            ],
            'app_profile' => [
                'params' => ['{_locale}' => 'en'],
            ],
            // Logout only accepts POST with a CSRF token, see LogoutTest.
            'app_logout' => [
                'statusCodes' => ['POST' => 403],
            ],
        ];

    public function testAllRoutesAreProtected(): void
    {
        $this->runTests(static::createClient());
    }
}
