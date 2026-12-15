<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Attribute\Configure;

/**
 * The spending limit of the exchange.
 *
 * The limit is a constructor argument. The container reads it from the
 * configuration, and a unit test passes a number.
 */
class BudgetPolicy
{
    /**
     * @param int $budgetCents The highest allowed price, in cents.
     */
    public function __construct(
        #[Configure('Santa.budgetCents')]
        public readonly int $budgetCents,
    ) {
    }

    /**
     * @param int $priceCents A price in cents.
     * @return bool Whether a gift with this price fits the budget.
     */
    public function allows(int $priceCents): bool
    {
        return $priceCents <= $this->budgetCents;
    }
}
