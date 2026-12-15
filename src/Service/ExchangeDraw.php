<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\UsersTable;
use Cake\Event\Event;
use Cake\Event\EventManagerInterface;

/**
 * Runs the Secret Santa draw for every elf in the workshop.
 *
 * The controller action and the console command both use this class. It gets
 * everything it needs through the constructor, and nobody registers it.
 */
class ExchangeDraw
{
    /**
     * @param \App\Service\SecretSantaMatcher $matcher Decides who gives to whom.
     * @param \App\Model\Table\UsersTable $users The participants.
     * @param \Cake\Event\EventManagerInterface $events Receives the `Exchange.drawn` event.
     */
    public function __construct(
        private SecretSantaMatcher $matcher,
        private UsersTable $users,
        private EventManagerInterface $events,
    ) {
    }

    /**
     * Draws the pairs and announces them with the `Exchange.drawn` event.
     *
     * @return list<\App\Service\Assignment>
     */
    public function run(): array
    {
        /** @var array<int, \App\Model\Entity\User> $users */
        $users = $this->users->find()
            ->orderBy(['Users.id' => 'ASC'])
            ->all()
            ->indexBy('id')
            ->toArray();

        $assignments = [];
        foreach ($this->matcher->match(array_keys($users)) as $giverId => $receiverId) {
            $assignments[] = new Assignment($users[$giverId], $users[$receiverId]);
        }

        $this->events->dispatch(new Event('Exchange.drawn', $this, ['assignments' => $assignments]));

        return $assignments;
    }
}
