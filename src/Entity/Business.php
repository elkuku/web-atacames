<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BusinessCategory;
use App\Repository\BusinessRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\OneToMany;
use Doctrine\ORM\Mapping\OrderBy;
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
    public string $description = '';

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
     * @var Collection<int, BusinessPhoto>
     */
    #[OneToMany(targetEntity: BusinessPhoto::class, mappedBy: 'business', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    public private(set) Collection $photos;

    #[Column]
    public bool $published = false;

    public function __construct()
    {
        $this->photos = new ArrayCollection();
    }

    /**
     * Adds a photo after the existing ones.
     */
    public function addPhoto(string $fileName): void
    {
        $position = 0;

        foreach ($this->photos as $photo) {
            $position = \max($position, $photo->position + 1);
        }

        $this->photos->add(new BusinessPhoto($this, $fileName, $position));
    }

    public function removePhoto(BusinessPhoto $photo): void
    {
        $this->photos->removeElement($photo);
    }

    /**
     * The photo that represents the business in the directory.
     */
    public function getCover(): ?BusinessPhoto
    {
        $cover = $this->photos->first();

        return false === $cover ? null : $cover;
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
