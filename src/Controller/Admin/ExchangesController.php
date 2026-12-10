<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AppController;
use Cake\Routing\Attribute\Get;
use Cake\Routing\Attribute\Prefix;
use Cake\Routing\Attribute\Scope;

/**
 * Back office: the gift exchanges Santa is planning.
 *
 * The namespace would give this controller the `Admin` prefix under `/admin`.
 * #[Prefix] keeps the prefix and moves it to `/backend`.
 */
#[Prefix('Admin', path: '/backend')]
#[Scope('/exchanges', namePrefix: 'admin:exchanges:')]
class ExchangesController extends AppController
{
    /**
     * GET /backend/exchanges
     *
     * @return void
     */
    #[Get(name: 'index')]
    public function index(): void
    {
        $exchanges = $this->fetchTable('Exchanges')
            ->find()
            ->orderBy(['Exchanges.draw_date' => 'ASC'])
            ->all();

        $this->set(compact('exchanges'));
    }
}
