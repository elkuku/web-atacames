<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BusinessCategory;
use App\Repository\BusinessRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Symfony\Component\Validator\Constraints as Assert;

#[Entity(repositoryClass: BusinessRepository::class)]
#[Assert\Expression(
    '(this.latitude === null) === (this.longitude === null)',
    message: 'business.coordinates',
)]
class Business
{
    #[Column, Id, GeneratedValue]
    public private(set) ?int $id = null;

    #[Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $name = '';

    /**
     * Set once when the business is created, so that links to it keep working after a rename.
     */
    #[Column(unique: true)]
    public string $slug = '';

    #[Column(length: 20)]
    #[Assert\NotNull]
    public ?BusinessCategory $category = null;

    #[Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    public string $descriptionEs = '';

    #[Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 5000)]
    public ?string $descriptionEn = null;

    #[Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 5000)]
    public ?string $descriptionDe = null;

    #[Column(nullable: true)]
    #[Assert\Length(max: 255)]
    public ?string $address = null;

    #[Column(nullable: true)]
    #[Assert\Range(min: -90, max: 90)]
    public ?float $latitude = null;

    #[Column(nullable: true)]
    #[Assert\Range(min: -180, max: 180)]
    public ?float $longitude = null;

    #[Column(length: 30, nullable: true)]
    #[Assert\Regex('/^\+?[\d ()-]{6,29}$/', message: 'business.phone')]
    public ?string $phone = null;

    #[Column(length: 30, nullable: true)]
    #[Assert\Regex(
        '/^\+[1-9](?:[ -]?\d){7,14}$/',
        message: 'business.whatsapp',
    )]
    public ?string $whatsapp = null;

    #[Column(nullable: true)]
    #[Assert\Url(requireTld: true)]
    #[Assert\Length(max: 255)]
    public ?string $website = null;

    #[Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 500)]
    public ?string $openingHours = null;

    /**
     * The file name in the directory "app.business_photo_dir".
     */
    #[Column(nullable: true)]
    public ?string $photo = null;

    #[Column]
    public bool $published = false;

    /**
     * Returns the Spanish description if there is no translation.
     */
    public function getDescription(string $locale): string
    {
        return match ($locale) {
            'en' => $this->descriptionEn,
            'de' => $this->descriptionDe,
            default => null,
        } ?? $this->descriptionEs;
    }

    /**
     * The link that opens a chat with the business. WhatsApp expects only digits in it.
     */
    public function getWhatsappUrl(): ?string
    {
        return null === $this->whatsapp
            ? null
            : 'https://wa.me/'.\preg_replace('/\D/', '', $this->whatsapp);
    }
}
