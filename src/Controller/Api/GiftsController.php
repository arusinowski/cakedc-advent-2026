<?php
declare(strict_types=1);

namespace App\Controller\Api;

use Cake\Routing\Attribute\Resource;

/**
 * Read-only JSON API for gifts.
 *
 * - #[Resource] connects the REST routes for the two actions below.
 * - The `Api` prefix and the `/api` path come from the namespace.
 * - The `.json` extension and the API middleware come from ApiController.
 */
#[Resource(only: ['index', 'view'])]
class GiftsController extends ApiController
{
    /**
     * GET /api/gifts
     *
     * @return void
     */
    public function index(): void
    {
        $gifts = $this->fetchTable('Gifts')
            ->find()
            ->orderBy(['Gifts.id' => 'ASC'])
            ->all();

        $this->set(compact('gifts'));
        $this->viewBuilder()->setOption('serialize', ['gifts']);
    }

    /**
     * GET /api/gifts/{id}
     *
     * @param int $id Gift id.
     * @return void
     */
    public function view(int $id): void
    {
        $gift = $this->fetchTable('Gifts')->get($id, contain: ['Wishlists']);

        $this->set(compact('gift'));
        $this->viewBuilder()->setOption('serialize', ['gift']);
    }
}
