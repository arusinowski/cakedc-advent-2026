<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\BudgetPolicy;
use PHPUnit\Framework\TestCase;

/**
 * The budget is a constructor argument, so the test passes a number.
 * The #[Configure] attribute matters only when the container builds the class.
 */
class BudgetPolicyTest extends TestCase
{
    public function testAPriceUpToTheBudgetIsAllowed(): void
    {
        $policy = new BudgetPolicy(2000);

        $this->assertTrue($policy->allows(1999));
        $this->assertTrue($policy->allows(2000));
        $this->assertFalse($policy->allows(2001));
    }
}
