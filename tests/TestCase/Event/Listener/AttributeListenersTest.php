<?php
declare(strict_types=1);

namespace App\Test\TestCase\Event\Listener;

use App\Application;
use App\Event\Listener\DrawNotificationListener;
use App\Event\Listener\GiftReservedListener;
use App\Event\Listener\WorkshopLogListener;
use Cake\AttributeResolver\AttributeResolver;
use Cake\AttributeResolver\ValueObject\AttributeInfo;
use Cake\Event\Attribute\EventListener;
use Cake\Event\EventManager;
use Cake\Log\Engine\ArrayLog;
use Cake\Log\Log;
use Cake\TestSuite\TestCase;
use ReflectionFunction;

/**
 * The listeners in src/Event/Listener subscribe with #[EventListener].
 * These tests register them the way the application does and then use
 * the model layer, with no HTTP request involved.
 */
class AttributeListenersTest extends TestCase
{
    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts', 'app.WorkshopLogs'];

    protected function setUp(): void
    {
        parent::setUp();

        Log::setConfig('workshop_test', ['className' => ArrayLog::class, 'scopes' => ['workshop']]);

        $app = new Application(CONFIG);
        $app->events(EventManager::instance());
    }

    protected function tearDown(): void
    {
        Log::drop('workshop_test');

        parent::tearDown();
    }

    public function testReserveWritesTheWorkshopLog(): void
    {
        $gifts = $this->getTableLocator()->get('Gifts');

        $this->assertTrue($gifts->reserve($gifts->get(1), 2));

        $log = $this->getTableLocator()->get('WorkshopLogs')->find()->firstOrFail();
        $this->assertSame('Gift.reserved', $log->event);
        $this->assertSame('Gift "Wool socks" was reserved.', $log->message);
    }

    public function testReleaseWritesTheWorkshopLogWithTheSameMethod(): void
    {
        $gifts = $this->getTableLocator()->get('Gifts');

        $this->assertTrue($gifts->release($gifts->get(2)));

        $log = $this->getTableLocator()->get('WorkshopLogs')->find()->firstOrFail();
        $this->assertSame('Gift.released', $log->event);
        $this->assertSame('Gift "Sleigh bell" is available again.', $log->message);
    }

    public function testClassLevelAttributeCallsTheInferredMethod(): void
    {
        $gifts = $this->getTableLocator()->get('Gifts');

        $gifts->reserve($gifts->get(1), 2);

        /** @var \Cake\Log\Engine\ArrayLog $engine */
        $engine = Log::engine('workshop_test');
        $this->assertSame(
            ['info: Ho ho ho! "Wool socks" is reserved. One gift less to worry about.'],
            $engine->read(),
        );
    }

    public function testReleaseDoesNotCallTheReservedListener(): void
    {
        $gifts = $this->getTableLocator()->get('Gifts');

        $gifts->release($gifts->get(2));

        /** @var \Cake\Log\Engine\ArrayLog $engine */
        $engine = Log::engine('workshop_test');
        $this->assertSame([], $engine->read());
    }

    public function testNothingIsDispatchedWhenTheGiftIsTaken(): void
    {
        $gifts = $this->getTableLocator()->get('Gifts');

        $this->assertFalse($gifts->reserve($gifts->get(2), 1));

        $this->assertSame(0, $this->getTableLocator()->get('WorkshopLogs')->find()->count());
    }

    /**
     * Two elves load the same free gift. The second one is too late, although
     * its copy of the gift still says "free".
     */
    public function testOnlyTheFirstOfTwoReservationsWins(): void
    {
        $gifts = $this->getTableLocator()->get('Gifts');
        $first = $gifts->get(1);
        $second = $gifts->get(1);

        $this->assertTrue($gifts->reserve($first, 1));
        $this->assertFalse($gifts->reserve($second, 2));

        $this->assertSame(1, $gifts->get(1)->reserved_by);
        $this->assertSame(1, $this->getTableLocator()->get('WorkshopLogs')->find()->count());
    }

    public function testThePriorityRunsTheLogListenerFirst(): void
    {
        $listeners = EventManager::instance()->listeners('Gift.reserved');

        $order = array_map(
            static fn(array $listener): string => new ReflectionFunction($listener['callable'])->getClosureThis()::class,
            $listeners,
        );
        $this->assertSame([WorkshopLogListener::class, GiftReservedListener::class], $order);
    }

    public function testTheResolverFindsEverySubscription(): void
    {
        $subscriptions = AttributeResolver::collection('listeners')
            ->withAttribute(EventListener::class)
            ->toArray();

        $found = array_map(
            static fn(AttributeInfo $info): string => $info->className . ' '
                . $info->getInstance(EventListener::class)->event,
            $subscriptions,
        );
        sort($found);
        $this->assertSame([
            DrawNotificationListener::class . ' Exchange.drawn',
            GiftReservedListener::class . ' Gift.reserved',
            WorkshopLogListener::class . ' Gift.released',
            WorkshopLogListener::class . ' Gift.reserved',
        ], $found);
    }
}
