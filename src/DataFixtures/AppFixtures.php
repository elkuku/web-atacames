<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Business;
use App\Entity\User;
use App\Enum\BusinessCategory;
use App\Enum\UserRole;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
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
        $restaurant->descriptionEs = 'Un restaurante inventado para el desarrollo.';
        $restaurant->descriptionEn = 'A made-up restaurant for development.';
        $restaurant->descriptionDe = 'Ein erfundenes Restaurant für die Entwicklung.';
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
        $hotel->descriptionEs = 'Un hotel inventado, solo en español.';
        $hotel->published = true;

        $manager->persist($hotel);

        $draft = new Business();
        $draft->name = 'Borrador de Ejemplo';
        $draft->slug = 'borrador-de-ejemplo';
        $draft->category = BusinessCategory::SHOP;
        $draft->descriptionEs = 'Una tienda inventada que no está publicada.';

        $manager->persist($draft);

        $manager->flush();
    }
}
