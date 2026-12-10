<?php
declare(strict_types=1);

namespace App\Controller\Component;

use App\Service\BudgetPolicy;
use Cake\Controller\Component;
use Cake\Controller\ComponentRegistry;

/**
 * Lets a controller apply the budget of the exchange.
 *
 * The registry and the config array are the usual component arguments.
 * The policy is an extra constructor argument that the container fills in.
 */
class BudgetComponent extends Component
{
    /**
     * @param \Cake\Controller\ComponentRegistry $registry The component registry.
     * @param \App\Service\BudgetPolicy $policy The spending limit.
     * @param array<string, mixed> $config The component configuration.
     */
    public function __construct(
        ComponentRegistry $registry,
        private BudgetPolicy $policy,
        array $config = [],
    ) {
        parent::__construct($registry, $config);
    }

    /**
     * @return int The budget in cents.
     */
    public function limit(): int
    {
        return $this->policy->budgetCents;
    }

    /**
     * Keeps the ideas that fit the budget.
     *
     * @param list<\App\Service\GiftIdea> $ideas The ideas to check.
     * @return list<\App\Service\GiftIdea>
     */
    public function affordable(array $ideas): array
    {
        return array_values(array_filter($ideas, fn($idea) => $this->policy->allows($idea->priceCents)));
    }
}
