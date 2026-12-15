<?php
declare(strict_types=1);

namespace App\Event;

use App\Service\AuditLog;
use Cake\Event\EventInterface;
use Cake\Event\EventListenerInterface;

/**
 * Records every draw in the workshop log.
 *
 * This listener uses the interface style, and the application lists it in
 * Application::eventListeners(). The container creates it as well.
 */
class ExchangeAuditListener implements EventListenerInterface
{
    /**
     * @param \App\Service\AuditLog $log Stores the entry.
     */
    public function __construct(private AuditLog $log)
    {
    }

    /**
     * @inheritDoc
     */
    public function implementedEvents(): array
    {
        return ['Exchange.drawn' => 'onDrawn'];
    }

    /**
     * @param \Cake\Event\EventInterface<\App\Service\ExchangeDraw> $event The `Exchange.drawn` event.
     * @return void
     */
    public function onDrawn(EventInterface $event): void
    {
        $this->log->record(
            $event->getName(),
            sprintf('The draw matched %d elves.', count($event->getData('assignments'))),
        );
    }
}
