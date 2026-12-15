<?php
declare(strict_types=1);

namespace App\Test\TestCase\Command;

use App\Notifier\NotifierInterface;
use App\Service\Randomizer\RandomizerInterface;
use App\Test\Support\FixedRandomizer;
use App\Test\Support\SpyNotifier;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * The command gets its service through the constructor, and the test
 * replaces dependencies with the same mockService() as an HTTP test.
 */
class SantaDrawCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Users', 'app.WorkshopLogs'];

    public function testDrawNotifiesAndKeepsTheSecret(): void
    {
        $spy = new SpyNotifier();
        $this->mockService(NotifierInterface::class, fn() => $spy);

        $this->exec('santa draw');

        $this->assertExitSuccess();
        $this->assertOutputContains('Jingle has a match');
        $this->assertOutputContains('2 elves notified.');
        $this->assertOutputNotContains('gives to');
        $this->assertCount(2, $spy->sent);
    }

    public function testNamesOptionPrintsThePairs(): void
    {
        $this->mockService(NotifierInterface::class, fn() => new SpyNotifier());
        $this->mockService(RandomizerInterface::class, fn() => new FixedRandomizer());

        $this->exec('santa draw --names');

        $this->assertExitSuccess();
        $this->assertOutputContains('Jingle gives to Twinkle');
        $this->assertOutputContains('Twinkle gives to Jingle');
    }
}
