<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Behavior;

use BadMethodCallException;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;

/**
 * The slug is filled on save, and behavior methods reach the table only on request.
 */
class SluggableBehaviorTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists'];

    public function testTheSlugIsFilledWhenAWishlistIsSaved(): void
    {
        $wishlists = $this->fetchTable('Wishlists');
        $wishlist = $wishlists->newEntity(['title' => 'Twinkle\'s Winter Wishes']);
        $wishlist->set('user_id', 2);

        $wishlists->saveOrFail($wishlist);

        $this->assertSame('twinkle-s-winter-wishes', $wishlist->slug);
    }

    public function testTheSlugFollowsTheTitle(): void
    {
        $wishlists = $this->fetchTable('Wishlists');
        $wishlist = $wishlists->get(1);

        $wishlist->set('title', 'Jingle wants books');
        $wishlists->saveOrFail($wishlist);

        $this->assertSame('jingle-wants-books', $wishlists->get(1)->slug);
    }

    public function testRequestDataCannotSetTheSlug(): void
    {
        $wishlists = $this->fetchTable('Wishlists');
        $wishlist = $wishlists->patchEntity($wishlists->get(1), ['slug' => 'admin']);

        $this->assertSame('jingle-s-wishlist', $wishlist->slug);
    }

    public function testTheTableProxiesTheMethodBecauseItOptedIn(): void
    {
        /** @var \App\Model\Table\WishlistsTable $wishlists */
        $wishlists = $this->fetchTable('Wishlists');

        $this->assertSame('ho-ho-ho', $wishlists->slugify('Ho ho ho!'));
    }

    public function testWithoutTheOptionTheMethodIsNotOnTheTable(): void
    {
        $table = new Table(['alias' => 'Wishlists', 'table' => 'wishlists']);
        $table->addBehavior('Sluggable');

        $this->assertSame('ho-ho-ho', $table->getBehavior('Sluggable')->slugify('Ho ho ho!'));

        $this->expectException(BadMethodCallException::class);
        /** @phpstan-ignore-next-line */
        $table->slugify('Ho ho ho!');
    }
}
