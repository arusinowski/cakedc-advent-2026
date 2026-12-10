<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * The tables of Santa's Workshop: elves (users), their wishlists and gifts,
 * gift exchanges, and the workshop log that event listeners write to.
 */
class CreateWorkshopSchema extends BaseMigration
{
    /**
     * @return void
     */
    public function change(): void
    {
        $this->table('users')
            ->addColumn('name', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addIndex(['email'], ['unique' => true])
            ->create();

        $this->table('wishlists')
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('title', 'string', ['limit' => 150, 'null' => false])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->create();

        $this->table('gifts')
            ->addColumn('wishlist_id', 'integer', ['null' => false])
            ->addColumn('title', 'string', ['limit' => 150, 'null' => false])
            ->addColumn('url', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('price_cents', 'integer', ['null' => false, 'default' => 0])
            ->addColumn('reserved_by', 'integer', ['null' => true, 'default' => null])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addForeignKey('wishlist_id', 'wishlists', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('reserved_by', 'users', 'id', ['delete' => 'SET_NULL'])
            ->create();

        $this->table('exchanges', ['id' => false, 'primary_key' => ['id']])
            ->addColumn('id', 'uuid', ['null' => false])
            ->addColumn('name', 'string', ['limit' => 150, 'null' => false])
            ->addColumn('budget_cents', 'integer', ['null' => false, 'default' => 0])
            ->addColumn('draw_date', 'date', ['null' => false])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->create();

        $this->table('workshop_logs')
            ->addColumn('event', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('message', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('created', 'datetime', ['null' => false])
            ->create();
    }
}
