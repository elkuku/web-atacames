<?php

declare(strict_types=1);

namespace App\Twig;

use App\Repository\LunchMenuRepository;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * The links to the Almuerzos page are shown only when it has a menu.
 */
final class LunchMenuExtension implements ResetInterface
{
    private ?bool $hasMenus = null;

    public function __construct(
        private readonly LunchMenuRepository $lunchMenuRepository,
    ) {
    }

    /**
     * The navbar and the home page both ask, so the answer is kept for the request.
     */
    #[AsTwigFunction('has_lunch_menus')]
    public function hasLunchMenus(): bool
    {
        return $this->hasMenus ??= null !== $this->lunchMenuRepository->findOneBy(['published' => true]);
    }

    public function reset(): void
    {
        $this->hasMenus = null;
    }
}
