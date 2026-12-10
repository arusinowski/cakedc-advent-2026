<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ExchangesFixture
 */
class ExchangesFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'id' => '019b0a2c-5d00-7000-8000-000000000001',
                'name' => 'Workshop Secret Santa 2026',
                'budget_cents' => 3000,
                'draw_date' => '2026-12-15',
                'created' => '2026-12-01 09:00:00',
                'modified' => '2026-12-01 09:00:00',
            ],
        ];
        parent::init();
    }
}
