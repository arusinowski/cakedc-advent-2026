<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Part 2: gifts get a free-text note that the search finder reads, and
 * wishlists get a slug that the Sluggable behavior fills.
 */
class AddGiftNotesAndWishlistSlug extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('gifts')
            ->addColumn('notes', 'text', ['null' => true, 'default' => null])
            ->update();

        $this->table('wishlists')
            ->addColumn('slug', 'string', ['limit' => 160, 'null' => true, 'default' => null])
            ->addIndex(['slug'])
            ->update();
    }
}
