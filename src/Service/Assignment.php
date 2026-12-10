<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\User;

/**
 * One result of the draw: the giver buys a gift for the receiver.
 */
final readonly class Assignment
{
    /**
     * @param \App\Model\Entity\User $giver The elf who buys the gift.
     * @param \App\Model\Entity\User $receiver The elf who gets it.
     */
    public function __construct(public User $giver, public User $receiver)
    {
    }
}
