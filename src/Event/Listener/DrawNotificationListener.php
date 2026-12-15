<?php
declare(strict_types=1);

namespace App\Event\Listener;

use App\Notifier\NotifierInterface;
use Cake\Event\Attribute\EventListener;
use Cake\Event\EventInterface;

/**
 * Tells every giver who they buy a gift for.
 *
 * The attribute is the subscription, as in part 1. The constructor argument
 * is new: the container creates the listener and passes the notifier.
 */
#[EventListener('Exchange.drawn')]
class DrawNotificationListener
{
    /**
     * @param \App\Notifier\NotifierInterface $notifier Delivers the messages.
     */
    public function __construct(private NotifierInterface $notifier)
    {
    }

    /**
     * @param \Cake\Event\EventInterface<\App\Service\ExchangeDraw> $event The `Exchange.drawn` event.
     * @return void
     */
    public function onExchangeDrawn(EventInterface $event): void
    {
        /** @var list<\App\Service\Assignment> $assignments */
        $assignments = $event->getData('assignments');

        foreach ($assignments as $assignment) {
            $this->notifier->notify(
                $assignment->giver->email,
                'Your Secret Santa match',
                sprintf(
                    'Ho ho ho, %s! You are the Secret Santa of %s.',
                    $assignment->giver->name,
                    $assignment->receiver->name,
                ),
            );
        }
    }
}
