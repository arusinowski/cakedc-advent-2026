<?php
declare(strict_types=1);

namespace App\Event\Listener;

use Cake\Event\Attribute\EventListener;
use Cake\Event\EventInterface;
use Cake\Log\Log;

/**
 * Tells Santa that a gift is taken.
 *
 * The attribute sits on the class and names no method. CakePHP infers the
 * method from the event name: `Gift.reserved` becomes `onGiftReserved()`.
 */
#[EventListener('Gift.reserved')]
class GiftReservedListener
{
    /**
     * @param \Cake\Event\EventInterface<\App\Model\Table\GiftsTable> $event The event.
     * @return void
     */
    public function onGiftReserved(EventInterface $event): void
    {
        /** @var \App\Model\Entity\Gift $gift */
        $gift = $event->getData('gift');

        Log::info(
            sprintf('Ho ho ho! "%s" is reserved. One gift less to worry about.', $gift->title),
            ['scope' => 'workshop'],
        );
    }
}
