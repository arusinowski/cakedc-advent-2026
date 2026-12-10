<?php
declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\AppController;
use Cake\Routing\Attribute\Extensions;
use Cake\Routing\Attribute\Middleware;
use Cake\View\JsonView;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Base class for the JSON API.
 *
 * Routing attributes on a parent class are inherited. Every API controller
 * gets the `.json` extension and the middleware below without repeating them.
 * The class is abstract, so it connects no routes of its own.
 *
 * The middleware is an inline closure, which PHP 8.5 allows inside attributes.
 */
#[Extensions(['json'])]
#[Middleware(static function (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
    return $handler->handle($request)->withHeader('X-Workshop-Api', '1');
})]
abstract class ApiController extends AppController
{
    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->viewBuilder()->setClassName(JsonView::class);
    }
}
