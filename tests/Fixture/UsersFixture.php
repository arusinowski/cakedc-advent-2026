<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * UsersFixture
 */
class UsersFixture extends TestFixture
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
                'name' => 'Jingle',
                'email' => 'jingle@workshop.test',
                'created' => '2026-12-01 09:00:00',
                'modified' => '2026-12-01 09:00:00',
            ],
            [
                'id' => 2,
                'name' => 'Twinkle',
                'email' => 'twinkle@workshop.test',
                'created' => '2026-12-01 09:00:00',
                'modified' => '2026-12-01 09:00:00',
            ],
        ];
        parent::init();
    }
}
