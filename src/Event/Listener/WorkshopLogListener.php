<?php
declare(strict_types=1);

namespace App\Event\Listener;

use Cake\Event\Attribute\EventListener;
use Cake\Event\EventInterface;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Writes every reservation and release to the workshop log.
 *
 * The attributes are the whole subscription: this class implements no
 * interface and has no implementedEvents() method.
 */
class WorkshopLogListener
{
    use LocatorAwareTrait;

    /**
     * One method, two events. The priority of 5 runs it before
     * listeners that use the default priority of 10.
     *
     * @param \Cake\Event\EventInterface<\App\Model\Table\GiftsTable> $event The event.
     * @return void
     */
    #[EventListener('Gift.reserved', priority: 5)]
    #[EventListener('Gift.released', priority: 5)]
    public function record(EventInterface $event): void
    {
        /** @var \App\Model\Entity\Gift $gift */
        $gift = $event->getData('gift');
        $logs = $this->fetchTable('WorkshopLogs');

        $logs->saveOrFail($logs->newEntity([
            'event' => $event->getName(),
            'message' => $event->getName() === 'Gift.reserved'
                ? sprintf('Gift "%s" was reserved.', $gift->title)
                : sprintf('Gift "%s" is available again.', $gift->title),
        ]));
    }
}
