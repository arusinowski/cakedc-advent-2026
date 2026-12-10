<?php
declare(strict_types=1);

namespace App\Service;

use App\Service\Randomizer\RandomizerInterface;
use InvalidArgumentException;

/**
 * Decides who gives a gift to whom.
 *
 * The class knows nothing about the framework: no database, no configuration,
 * no static calls. Its only dependency arrives through the constructor.
 */
class SecretSantaMatcher
{
    /**
     * @param \App\Service\Randomizer\RandomizerInterface $randomizer Orders the participants.
     */
    public function __construct(private RandomizerInterface $randomizer)
    {
    }

    /**
     * Matches every participant with another one.
     *
     * The participants are shuffled and each one gives to the next in line,
     * so nobody draws themselves and everybody receives exactly one gift.
     *
     * @param list<int> $participants The ids of the participants.
     * @return array<int, int> The receiver id for each giver id.
     */
    public function match(array $participants): array
    {
        $participants = array_values(array_unique($participants));
        $count = count($participants);
        if ($count < 2) {
            throw new InvalidArgumentException('A draw needs at least two participants.');
        }

        $order = $this->randomizer->shuffle($participants);
        $pairs = [];
        foreach ($order as $position => $giver) {
            $pairs[$giver] = $order[($position + 1) % $count];
        }

        return $pairs;
    }
}
