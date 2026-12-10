<?php
declare(strict_types=1);

namespace App\Test\TestCase\Container;

use App\Application;
use App\Model\Table\GiftsTable;
use App\Model\Table\WorkshopLogsTable;
use App\Notifier\MailNotifier;
use App\Notifier\NotifierInterface;
use App\Service\AuditLog;
use App\Service\BudgetPolicy;
use App\Service\ExchangeDraw;
use App\Service\Randomizer\RandomizerInterface;
use App\Service\Randomizer\SecureRandomizer;
use App\Service\SecretSantaMatcher;
use ArgumentCountError;
use Cake\Container\Container;
use Cake\Container\ContainerInterface;
use Cake\Container\Exception\NotFoundException;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableContainer;
use Cake\TestSuite\TestCase;
use ReflectionProperty;

/**
 * What the container of the application does with classes nobody registered.
 */
class AutoWiringTest extends TestCase
{
    private ContainerInterface $container;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Application(CONFIG)->getContainer();
    }

    public function testAConcreteClassNeedsNoRegistration(): void
    {
        $this->assertFalse($this->container->hasDefinition(ExchangeDraw::class), 'Nobody registered it.');
        $this->assertTrue($this->container->has(ExchangeDraw::class), 'The class exists, so it can be built.');

        $this->assertInstanceOf(ExchangeDraw::class, $this->container->get(ExchangeDraw::class));
    }

    public function testGetSharesAnAutoWiredInstanceAndGetNewDoesNot(): void
    {
        $matcher = $this->container->get(SecretSantaMatcher::class);

        $this->assertSame($matcher, $this->container->get(SecretSantaMatcher::class));
        $this->assertNotSame($matcher, $this->container->getNew(SecretSantaMatcher::class));
    }

    public function testMakePassesNamedConstructorArguments(): void
    {
        $policy = $this->container->make(BudgetPolicy::class, ['budgetCents' => 1000]);

        $this->assertSame(1000, $policy->budgetCents);
    }

    public function testTheConfigureAttributeReadsTheConfiguration(): void
    {
        Configure::write('Santa.budgetCents', 4200);

        $this->assertSame(4200, $this->container->getNew(BudgetPolicy::class)->budgetCents);
    }

    public function testAnInterfaceComesFromTheServiceProvider(): void
    {
        $this->assertTrue($this->container->has(RandomizerInterface::class));
        $this->assertInstanceOf(SecureRandomizer::class, $this->container->get(RandomizerInterface::class));
    }

    public function testAnInterfaceWithoutABindingCannotBeBuilt(): void
    {
        $this->expectException(NotFoundException::class);

        new Container()->get(NotifierInterface::class);
    }

    /**
     * A class named in a definition is built from that definition.
     * Auto-wiring does not fill in its constructor arguments.
     */
    public function testABoundClassIsNotAutoWired(): void
    {
        $container = new Container();
        $container->add(NotifierInterface::class, MailNotifier::class);

        $this->expectException(ArgumentCountError::class);
        $container->get(NotifierInterface::class);
    }

    public function testAServiceGetsTheTableOfTheLocator(): void
    {
        $log = $this->container->get(AuditLog::class);

        $this->assertSame(
            $this->fetchTable(WorkshopLogsTable::class),
            new ReflectionProperty(AuditLog::class, 'logs')->getValue($log),
        );
    }

    /**
     * Listeners are built while the application boots. The table locator of
     * the application must be in place before that.
     */
    public function testAServiceBuiltAtBootGetsTheTableOfTheLocator(): void
    {
        $app = new Application(CONFIG);
        $app->bootstrap();

        $log = $app->getContainer()->get(AuditLog::class);

        $this->assertSame(
            FactoryLocator::get('Table')->get(WorkshopLogsTable::class),
            new ReflectionProperty(AuditLog::class, 'logs')->getValue($log),
        );
    }

    /**
     * The delegates are asked in the order they were added. Auto-wiring is the
     * first one by default and can build every class, also a table, but that
     * table is a second object that the table locator does not know.
     */
    public function testTheTableContainerMustComeBeforeAutoWiring(): void
    {
        $located = $this->fetchTable(GiftsTable::class);

        $container = new Container();
        $container->delegate(new TableContainer());
        $this->assertNotSame($located, $container->get(GiftsTable::class));

        $container = new Container();
        $container->disableAutoWiring()
            ->delegate(new TableContainer())
            ->enableAutoWiring();
        $this->assertSame($located, $container->get(GiftsTable::class));
    }
}
