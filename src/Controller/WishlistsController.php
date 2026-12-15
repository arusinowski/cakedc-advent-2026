<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Cake\Routing\Attribute\Extensions;
use Cake\Routing\Attribute\Get;
use Cake\Routing\Attribute\Post;
use Cake\Routing\Attribute\Scope;
use Cake\View\JsonView;

/**
 * Wishlists of the workshop elves.
 *
 * Every route of this controller is declared here, next to the action it
 * points to. The class attributes apply to all of them.
 */
#[Scope('/wishlists', namePrefix: 'wishlists:', patterns: ['id' => '\d+'])]
#[Extensions(['json'])]
class WishlistsController extends AppController
{
    /**
     * View classes for content negotiation: `/wishlists.json` renders JSON.
     *
     * @return array<class-string<\Cake\View\View>>
     */
    public function viewClasses(): array
    {
        return [JsonView::class];
    }

    /**
     * GET /wishlists
     *
     * @return void
     */
    #[Get(name: 'index')]
    public function index(): void
    {
        $wishlists = $this->fetchTable('Wishlists')
            ->find()
            ->contain(['Users'])
            ->orderBy(['Wishlists.title' => 'ASC'])
            ->all();

        $this->set(compact('wishlists'));
        $this->viewBuilder()->setOption('serialize', ['wishlists']);
    }

    /**
     * GET /wishlists/{id}
     *
     * @param int $id Wishlist id, taken from the `{id}` placeholder.
     * @return void
     */
    #[Get('/{id}', name: 'view')]
    public function view(int $id): void
    {
        $wishlist = $this->fetchTable('Wishlists')->get($id, contain: ['Users', 'Gifts']);
        $elves = $this->fetchTable('Users')->find('list')->orderBy(['name' => 'ASC'])->toArray();
        $gift = $this->fetchTable('Gifts')->newEmptyEntity();

        $this->set(compact('wishlist', 'elves', 'gift'));
        $this->viewBuilder()->setOption('serialize', ['wishlist']);
    }

    /**
     * POST /wishlists/{id}/gifts
     *
     * @param int $id Wishlist id.
     * @return \Cake\Http\Response|null
     */
    #[Post('/{id}/gifts', name: 'addGift')]
    public function addGift(int $id): ?Response
    {
        $wishlist = $this->fetchTable('Wishlists')->get($id);
        $gifts = $this->fetchTable('Gifts');

        // Request data can set only the fields in Gift::$patchable.
        // The wishlist comes from the URL, so the application sets it with set().
        $gift = $gifts->newEntity($this->request->getData());
        $gift->set('wishlist_id', $wishlist->id);
        if ($gifts->save($gift)) {
            $this->Flash->success(__('{0} is on the wishlist.', $gift->title));
        } else {
            $this->Flash->error(__('The gift could not be added. Check the title, link and price.'));
        }

        return $this->redirect(['_name' => 'wishlists:view', 'id' => $wishlist->id]);
    }
}
