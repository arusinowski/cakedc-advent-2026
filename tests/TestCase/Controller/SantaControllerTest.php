<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Notifier\NotifierInterface;
use App\Service\BudgetPolicy;
use App\Service\Randomizer\RandomizerInterface;
use App\Test\Support\FixedClock;
use App\Test\Support\FixedRandomizer;
use App\Test\Support\SpyNotifier;
use Cake\Cache\Cache;
use Cake\Core\Configure;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Psr\Clock\ClockInterface;

/**
 * Full requests through the application. Each test replaces only the
 * dependency it cares about, and the container wires the rest as in production.
 */
class SantaControllerTest extends TestCase
{
    use HttpClientTrait;
    use IntegrationTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts', 'app.WorkshopLogs'];

    private const string IDEAS_URL = 'https://ideas.workshop.invalid/gifts.json';

    protected function setUp(): void
    {
        parent::setUp();

        // The Santa pages are closed from 24 to 26 December. A fixed open day
        // keeps the suite green on those days too; two tests set their own clock.
        $this->mockService(ClockInterface::class, fn() => new FixedClock('2026-12-10 10:00:00'));

        // No test asks the real service, also when GIFT_IDEAS_URL is set.
        Configure::write('Santa.ideasUrl', self::IDEAS_URL);

        // The rate limiter of the draw counts requests in the default cache.
        Cache::clear('default');
    }

    public function testTheSampleIdeasOfTheDemoAreShownWithinTheBudget(): void
    {
        $sample = (string)file_get_contents(WWW_ROOT . 'gift-ideas.json');
        $this->mockClientGet(self::IDEAS_URL, $this->newClientResponse(200, [], $sample));

        $this->get('/santa/ideas');

        $this->assertResponseOk();
        $this->assertResponseContains('Reindeer mug');
        $this->assertResponseNotContains('Rocking horse');
    }

    public function testTheDrawIsRateLimited(): void
    {
        $this->mockService(NotifierInterface::class, fn() => new SpyNotifier());
        $this->enableCsrfToken();

        $this->post('/santa/draw');

        $this->assertHeader('X-RateLimit-Limit', '10');
    }

    public function testDrawNotifiesEveryGiver(): void
    {
        $spy = new SpyNotifier();
        $this->mockService(NotifierInterface::class, fn() => $spy);
        $this->mockService(RandomizerInterface::class, fn() => new FixedRandomizer());
        $this->enableCsrfToken();

        $this->post('/santa/draw');

        $this->assertRedirect('/wishlists');
        $this->assertSame([
            'jingle@workshop.test' => 'Ho ho ho, Jingle! You are the Secret Santa of Twinkle.',
            'twinkle@workshop.test' => 'Ho ho ho, Twinkle! You are the Secret Santa of Jingle.',
        ], $spy->sent);
    }

    public function testDrawIsRecordedByTheListenerFromEventListeners(): void
    {
        $this->mockService(NotifierInterface::class, fn() => new SpyNotifier());
        $this->enableCsrfToken();

        $this->post('/santa/draw');

        $log = $this->getTableLocator()->get('WorkshopLogs')->find()->where(['event' => 'Exchange.drawn'])->firstOrFail();
        $this->assertSame('The draw matched 2 elves.', $log->message);
    }

    public function testTheMiddlewareGetsItsClockFromTheContainer(): void
    {
        $spy = new SpyNotifier();
        $this->mockService(NotifierInterface::class, fn() => $spy);
        $this->mockService(ClockInterface::class, fn() => new FixedClock('2026-12-24 10:00:00'));
        $this->enableCsrfToken();

        $this->post('/santa/draw');

        $this->assertResponseCode(503);
        $this->assertSame([], $spy->sent, 'Nobody is notified while the workshop is closed.');
    }

    public function testTheDayBeforeTheWindowIsOpen(): void
    {
        $this->mockService(NotifierInterface::class, fn() => new SpyNotifier());
        $this->mockService(ClockInterface::class, fn() => new FixedClock('2026-12-23 23:59:59'));
        $this->enableCsrfToken();

        $this->post('/santa/draw');

        $this->assertRedirect('/wishlists');
    }

    public function testIdeasShowsOnlyWhatFitsTheBudget(): void
    {
        $this->mockClientGet(self::IDEAS_URL, $this->newClientResponse(200, [], (string)json_encode([
            ['title' => 'Candy cane', 'price_cents' => 300, 'url' => 'https://shop.test/candy-cane'],
            ['title' => 'Sleigh', 'price_cents' => 250000, 'url' => 'https://shop.test/sleigh'],
        ])));

        $this->get('/santa/ideas');

        $this->assertResponseOk();
        $this->assertResponseContains('Candy cane');
        $this->assertResponseNotContains('Sleigh');
    }

    public function testTheComponentGetsThePolicyFromTheContainer(): void
    {
        $this->mockService(BudgetPolicy::class, fn() => new BudgetPolicy(100));
        $this->mockClientGet(self::IDEAS_URL, $this->newClientResponse(200, [], (string)json_encode([
            ['title' => 'Candy cane', 'price_cents' => 300, 'url' => 'https://shop.test/candy-cane'],
        ])));

        $this->get('/santa/ideas');

        $this->assertResponseContains('No idea fits the budget.');
    }

    public function testTrustedMarkupIsNotEscapedButTheTitleInsideIs(): void
    {
        $this->mockClientGet(self::IDEAS_URL, $this->newClientResponse(200, [], (string)json_encode([
            ['title' => 'Bells & <b>whistles</b>', 'price_cents' => 300, 'url' => 'https://shop.test/bells'],
        ])));

        $this->get('/santa/ideas');

        $this->assertResponseContains('<strong>Bells &amp; &lt;b&gt;whistles&lt;/b&gt;</strong>');
    }

    public function testIdeasSaysWhenTheServiceIsDown(): void
    {
        $this->mockClientGet(self::IDEAS_URL, $this->newClientResponse(500));

        $this->get('/santa/ideas');

        $this->assertResponseOk();
        $this->assertResponseContains('The idea service does not answer.');
    }
}
