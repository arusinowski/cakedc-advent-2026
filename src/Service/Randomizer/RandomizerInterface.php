<?php
declare(strict_types=1);

namespace App\Service\Randomizer;

/**
 * The one source of randomness in the Secret Santa draw.
 *
 * It is an interface so that a test can replace it with a fixed order.
 */
interface RandomizerInterface
{
    /**
     * Returns the items in a new order.
     *
     * @template T
     * @param list<T> $items The items to shuffle.
     * @return list<T>
     */
    public function shuffle(array $items): array;
}
