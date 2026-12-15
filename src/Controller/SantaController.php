<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ExchangeDraw;
use App\Service\GiftIdeaService;
use App\Service\GiftIdeasUnavailableException;
use Cake\Http\Response;
use Cake\Routing\Attribute\Get;
use Cake\Routing\Attribute\Middleware;
use Cake\Routing\Attribute\Post;
use Cake\Routing\Attribute\Scope;

/**
 * The Secret Santa pages.
 *
 * Every service arrives as an action argument. The controller creates
 * nothing and looks nothing up.
 *
 * @property \App\Controller\Component\BudgetComponent $Budget
 */
#[Scope('/santa', namePrefix: 'santa:')]
#[Middleware('workshop-open')]
class SantaController extends AppController
{
    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Budget');
    }

    /**
     * Gift ideas that fit the budget of the exchange.
     *
     * @param \App\Service\GiftIdeaService $ideas Fetches ideas from the external service.
     * @return void
     */
    #[Get('/ideas', name: 'ideas')]
    public function ideas(GiftIdeaService $ideas): void
    {
        try {
            $found = $this->Budget->affordable($ideas->fetch());
            $available = true;
        } catch (GiftIdeasUnavailableException) {
            $found = [];
            $available = false;
        }

        $this->set('ideas', $found);
        $this->set('available', $available);
        $this->set('limit', $this->Budget->limit());
    }

    /**
     * Runs the draw. The listeners of `Exchange.drawn` do the rest.
     *
     * @param \App\Service\ExchangeDraw $draw Runs the draw.
     * @return \Cake\Http\Response|null
     */
    #[Post('/draw', name: 'draw')]
    #[Middleware('throttle')]
    public function draw(ExchangeDraw $draw): ?Response
    {
        $assignments = $draw->run();

        $this->Flash->success(__('{0} elves have their match. Check your email!', count($assignments)));

        return $this->redirect(['_name' => 'wishlists:index']);
    }
}
