<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Randomizer\SecureRandomizer;
use App\Service\SecretSantaMatcher;
use App\Test\Support\FixedRandomizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * A plain PHPUnit test: no fixtures, no configuration, no application.
 * The matcher gets its one dependency from the test.
 */
class SecretSantaMatcherTest extends TestCase
{
    public function testEveryParticipantGivesToTheNextOne(): void
    {
        $matcher = new SecretSantaMatcher(new FixedRandomizer());

        $this->assertSame([1 => 2, 2 => 3, 3 => 1], $matcher->match([1, 2, 3]));
    }

    public function testNobodyDrawsThemselvesWithARealShuffle(): void
    {
        $matcher = new SecretSantaMatcher(new SecureRandomizer());

        $pairs = $matcher->match(range(1, 50));

        $this->assertCount(50, $pairs);
        foreach ($pairs as $giver => $receiver) {
            $this->assertNotSame($giver, $receiver);
        }
        $receivers = array_values($pairs);
        sort($receivers);
        $this->assertSame(range(1, 50), $receivers, 'Everybody receives exactly one gift.');
    }

    public function testDuplicatesCountOnce(): void
    {
        $matcher = new SecretSantaMatcher(new FixedRandomizer());

        $this->assertSame([1 => 2, 2 => 1], $matcher->match([1, 2, 2, 1]));
    }

    public function testOneParticipantIsNotADraw(): void
    {
        $matcher = new SecretSantaMatcher(new FixedRandomizer());

        $this->expectException(InvalidArgumentException::class);
        $matcher->match([1]);
    }
}
