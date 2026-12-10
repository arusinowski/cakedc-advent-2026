<?php
declare(strict_types=1);

namespace App\Service;

/**
 * A gift idea from the external idea service.
 */
final readonly class GiftIdea
{
    /**
     * @param string $title The name of the gift.
     * @param int $priceCents The price in cents.
     * @param string $url Where to buy it.
     */
    public function __construct(public string $title, public int $priceCents, public string $url)
    {
    }
}
