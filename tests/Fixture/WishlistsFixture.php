<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * WishlistsFixture
 */
class WishlistsFixture extends TestFixture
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
                'user_id' => 1,
                'title' => 'Jingle\'s wishlist',
                'slug' => 'jingle-s-wishlist',
                'created' => '2026-12-01 09:00:00',
                'modified' => '2026-12-01 09:00:00',
            ],
        ];
        parent::init();
    }
}
