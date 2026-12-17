<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Business;
use PHPUnit\Framework\TestCase;

class BusinessTest extends TestCase
{
    public function testWhatsappUrlContainsOnlyDigits(): void
    {
        $business = new Business();
        self::assertNull($business->getWhatsappUrl());

        $business->whatsapp = '+593 99-123 4567';
        self::assertSame('https://wa.me/593991234567', $business->getWhatsappUrl());
    }
}
