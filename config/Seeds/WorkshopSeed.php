<?php
declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * Demo data for Santa's Workshop: three elves, their wishlists and gifts,
 * and one gift exchange.
 */
class WorkshopSeed extends BaseSeed
{
    /**
     * @return void
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $stamps = ['created' => $now, 'modified' => $now];

        $this->table('users')->insert([
            ['id' => 1, 'name' => 'Jingle', 'email' => 'jingle@workshop.test'] + $stamps,
            ['id' => 2, 'name' => 'Twinkle', 'email' => 'twinkle@workshop.test'] + $stamps,
            ['id' => 3, 'name' => 'Pepper', 'email' => 'pepper@workshop.test'] + $stamps,
        ])->save();

        $this->table('wishlists')->insert([
            ['id' => 1, 'user_id' => 1, 'title' => 'Jingle\'s wishlist', 'slug' => 'jingle-s-wishlist'] + $stamps,
            ['id' => 2, 'user_id' => 2, 'title' => 'Twinkle\'s wishlist', 'slug' => 'twinkle-s-wishlist'] + $stamps,
            ['id' => 3, 'user_id' => 3, 'title' => 'Pepper\'s wishlist', 'slug' => 'pepper-s-wishlist'] + $stamps,
        ])->save();

        $gift = static fn(
            int $id,
            int $wishlist,
            string $title,
            int $price,
            ?string $url = null,
            ?string $notes = null,
        ): array => [
            'id' => $id,
            'wishlist_id' => $wishlist,
            'title' => $title,
            'url' => $url,
            'price_cents' => $price,
            'notes' => $notes,
            'reserved_by' => null,
        ] + $stamps;

        $this->table('gifts')->insert([
            $gift(1, 1, 'Wool socks', 1500, 'https://example.com/socks', 'Warm, size 38. Red or green.'),
            $gift(2, 1, 'Sleigh bell', 2500),
            $gift(3, 2, 'Hot chocolate set', 1800),
            $gift(4, 2, 'Snow globe', 2200, 'https://example.com/snow-globe', 'The one with the red sleigh inside.'),
            $gift(5, 3, 'Gingerbread cookbook', 2000),
            $gift(6, 3, 'Reindeer slippers', 2900, null, 'Size 42, with red noses.'),
            $gift(7, 3, 'Music box', 4500),
        ])->save();

        $this->table('exchanges')->insert([
            [
                'id' => '019b0a2c-5d00-7000-8000-000000000001',
                'name' => 'Workshop Secret Santa 2026',
                'budget_cents' => 3000,
                'draw_date' => '2026-12-15',
            ] + $stamps,
        ])->save();
    }
}
