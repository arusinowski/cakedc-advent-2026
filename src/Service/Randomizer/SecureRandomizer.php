<?php
declare(strict_types=1);

namespace App\Service\Randomizer;

use Random\Randomizer;

/**
 * Shuffles with PHP's cryptographically secure engine.
 */
class SecureRandomizer implements RandomizerInterface
{
    /**
     * @inheritDoc
     */
    public function shuffle(array $items): array
    {
        return new Randomizer()->shuffleArray($items);
    }
}
