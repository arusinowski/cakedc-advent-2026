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
     * Optional filters: `q` (text in the title or notes), `max_cents` (highest
     * price) and `available=1` (not reserved). Each one adds a custom finder.
     *
     * @return void
     */
    public function index(): void
    {
        $query = $this->fetchTable('Gifts')
            ->find()
            ->orderBy(['Gifts.id' => 'ASC']);

        $term = $this->request->getQuery('q');
        if (is_string($term) && trim($term) !== '') {
            $query->find('search', term: trim($term));
        }
        $max = $this->request->getQuery('max_cents');
        if (is_numeric($max)) {
            $query->find('withinBudget', max: (int)$max);
        }
        if ($this->request->getQuery('available')) {
            $query->find('available');
        }
        $gifts = $query->all();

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
