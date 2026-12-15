<?php
declare(strict_types=1);

namespace App\Test\Support;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * A clock that always shows the same moment.
 */
class FixedClock implements ClockInterface
{
    /**
     * @param string $now The moment, in a format DateTimeImmutable understands.
     */
    public function __construct(private string $now)
    {
    }

    /**
     * @inheritDoc
     */
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->now);
    }
}
