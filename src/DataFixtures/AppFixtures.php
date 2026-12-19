<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Business;
use App\Entity\LunchMenu;
use App\Entity\User;
use App\Enum\BusinessCategory;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

class AppFixtures extends Fixture
{
    public function __construct(
        #[Autowire(param: 'app.lunch_menu_dir')]
        private readonly string $lunchMenuDir,
    ) {
    }

    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $manager->persist(
            new User()
                ->setIdentifier('user')
        );

        $manager->persist(
            new User()
                ->setIdentifier('admin')
                ->setRole(UserRole::ADMIN)
        );

        $manager->persist(
            new User()
                ->setIdentifier('editor')
                ->setRole(UserRole::EDITOR)
        );

        $restaurant = new Business();
        $restaurant->name = 'Restaurante de Ejemplo';
        $restaurant->slug = 'restaurante-de-ejemplo';
        $restaurant->category = BusinessCategory::RESTAURANT;
        $restaurant->description = 'Un restaurante inventado para el desarrollo.';
        $restaurant->address = 'Malecón, Atacames';
        $restaurant->latitude = 0.8689;
        $restaurant->longitude = -79.8464;
        $restaurant->phone = '+593 6 000 0000';
        $restaurant->whatsapp = '+593 99 000 0000';
        $restaurant->website = 'https://example.com';
        $restaurant->openingHours = "Lunes a viernes: 9:00 - 21:00\nSábado y domingo: 8:00 - 23:00";
        $restaurant->published = true;

        $manager->persist($restaurant);

        $hotel = new Business();
        $hotel->name = 'Hotel de Ejemplo';
        $hotel->slug = 'hotel-de-ejemplo';
        $hotel->category = BusinessCategory::HOTEL;
        $hotel->description = 'Un hotel inventado.';
        $hotel->published = true;

        $manager->persist($hotel);

        $draft = new Business();
        $draft->name = 'Borrador de Ejemplo';
        $draft->slug = 'borrador-de-ejemplo';
        $draft->category = BusinessCategory::SHOP;
        $draft->description = 'Una tienda inventada que no está publicada.';

        $manager->persist($draft);

        $menus = [
            'Restaurante de Ejemplo' => 'almuerzo-ejemplo.jpg',
            'El Encocado' => 'almuerzo-el-encocado.jpg',
            'La Marimba' => 'almuerzo-la-marimba.jpg',
            'Cevichería Súa' => 'almuerzo-cevicheria-sua.jpg',
            'Donde la Negra' => 'almuerzo-donde-la-negra.jpg',
            'Restaurante El Malecón' => 'almuerzo-el-malecon.jpg',
            'Tonsupa Grill' => 'almuerzo-tonsupa-grill.jpg',
        ];
        $filesystem = new Filesystem();

        foreach ($menus as $restaurant => $fileName) {
            $menu = new LunchMenu();
            $menu->restaurant = $restaurant;
            $menu->fileName = $fileName;
            $filesystem->copy(__DIR__.'/files/'.$fileName, $this->lunchMenuDir.'/'.$fileName);

            $manager->persist($menu);
        }

        $manager->flush();
    }
}
