<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;
use Cake\Routing\Attribute\Delete;
use Cake\Routing\Attribute\Middleware;
use Cake\Routing\Attribute\Post;
use Cake\Routing\Attribute\Scope;

/**
 * Reserving and releasing gifts.
 *
 * Both actions share one URL, `/gifts/{id}/reservation`. The HTTP method
 * decides which action runs. The `throttle` middleware is registered in
 * Application::routes() and allows 10 requests per minute for each client.
 */
#[Scope('/gifts', namePrefix: 'gifts:', patterns: ['id' => '\d+'])]
#[Middleware('throttle')]
class GiftsController extends AppController
{
    /**
     * POST /gifts/{id}/reservation
     *
     * @param int $id Gift id.
     * @return \Cake\Http\Response|null
     */
    #[Post('/{id}/reservation', name: 'reserve')]
    public function reserve(int $id): ?Response
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->get($id);
        $userId = (int)$this->request->getData('user_id');
        if (!$this->fetchTable('Users')->exists(['id' => $userId])) {
            throw new BadRequestException(__('Choose the elf who reserves the gift.'));
        }

        if ($gifts->reserve($gift, $userId)) {
            $this->Flash->success(__('{0} is reserved. Keep it a secret!', $gift->title));
        } else {
            $this->Flash->error(__('{0} is already reserved by another elf.', $gift->title));
        }

        return $this->redirect(['_name' => 'wishlists:view', 'id' => $gift->wishlist_id]);
    }

    /**
     * DELETE /gifts/{id}/reservation
     *
     * @param int $id Gift id.
     * @return \Cake\Http\Response|null
     */
    #[Delete('/{id}/reservation', name: 'release')]
    public function release(int $id): ?Response
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->get($id);

        if ($gifts->release($gift)) {
            $this->Flash->success(__('{0} is available again.', $gift->title));
        } else {
            $this->Flash->error(__('{0} was not reserved.', $gift->title));
        }

        return $this->redirect(['_name' => 'wishlists:view', 'id' => $gift->wishlist_id]);
    }
}
