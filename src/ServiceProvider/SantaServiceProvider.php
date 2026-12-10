<?php
declare(strict_types=1);

namespace App\ServiceProvider;

use App\Notifier\MailNotifier;
use App\Notifier\NotifierInterface;
use App\Service\Randomizer\RandomizerInterface;
use App\Service\Randomizer\SecureRandomizer;
use Cake\Chronos\ClockFactory;
use Cake\Container\ContainerInterface;
use Cake\Container\ServiceProvider;
use Cake\Event\EventManager;
use Cake\Event\EventManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * The only wiring of the Secret Santa module.
 *
 * Auto-wiring builds every concrete class. An interface has no constructor,
 * so the container needs to know which class stands behind it. That choice,
 * and nothing else, is made here.
 */
class SantaServiceProvider extends ServiceProvider
{
    /**
     * @var list<string>
     */
    protected array $provides = [
        RandomizerInterface::class,
        NotifierInterface::class,
        ClockInterface::class,
        EventManagerInterface::class,
    ];

    /**
     * @inheritDoc
     */
    public function services(ContainerInterface $container): void
    {
        $container->add(RandomizerInterface::class, SecureRandomizer::class);
        // MailNotifier has a constructor argument. Asking the container for the
        // class lets auto-wiring fill it in.
        $container->add(NotifierInterface::class, fn() => $container->get(MailNotifier::class));
        $container->add(ClockInterface::class, ClockFactory::class);
        $container->add(EventManagerInterface::class, fn() => EventManager::instance());
    }
}
