<?php

declare(strict_types=1);

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum BusinessCategory: string implements TranslatableInterface
{
    case RESTAURANT = 'restaurant';
    case BAR = 'bar';
    case HOTEL = 'hotel';
    case TOUR = 'tour';
    case SHOP = 'shop';
    case SERVICE = 'service';

    #[\Override]
    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('business.category.'.$this->value, locale: $locale);
    }

    /**
     * The class of the Bootstrap icon.
     */
    public function icon(): string
    {
        return match ($this) {
            self::RESTAURANT => 'bi-egg-fried',
            self::BAR => 'bi-cup-straw',
            self::HOTEL => 'bi-building',
            self::TOUR => 'bi-water',
            self::SHOP => 'bi-bag-fill',
            self::SERVICE => 'bi-tools',
        };
    }
}
