<?php
declare(strict_types=1);

namespace App\Test\Support;

use App\Service\Randomizer\RandomizerInterface;

/**
 * A randomizer that is not random: it keeps the order it was given.
 */
class FixedRandomizer implements RandomizerInterface
{
    /**
     * @inheritDoc
     */
    public function shuffle(array $items): array
    {
        return $items;
    }
}
