<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * GiftsFixture
 */
class GiftsFixture extends TestFixture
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
                'id' => 1,
                'wishlist_id' => 1,
                'title' => 'Wool socks',
                'url' => 'https://example.com/socks',
                'price_cents' => 1500,
                'notes' => 'Warm, size 38. Red or green.',
                'reserved_by' => null,
                'created' => '2026-12-01 09:00:00',
                'modified' => '2026-12-01 09:00:00',
            ],
            [
                'id' => 2,
                'wishlist_id' => 1,
                'title' => 'Sleigh bell',
                'url' => null,
                'price_cents' => 2500,
                'notes' => null,
                'reserved_by' => 2,
                'created' => '2026-12-01 09:00:00',
                'modified' => '2026-12-01 09:00:00',
            ],
        ];
        parent::init();
    }
}
