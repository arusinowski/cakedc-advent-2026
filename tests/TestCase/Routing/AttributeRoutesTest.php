<?php
declare(strict_types=1);

namespace App\Test\TestCase\Routing;

use App\Application;
use App\Controller\ErrorController;
use Cake\AttributeResolver\AttributeResolver;
use Cake\AttributeResolver\Enum\AttributeTargetType;
use Cake\Controller\Controller;
use Cake\Routing\Attribute\Resource;
use Cake\Routing\Attribute\Route;
use Cake\Routing\Router;
use Cake\TestSuite\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;

/**
 * Checks on the route table as a whole.
 *
 * The Attribute Resolver knows every attribute on every controller, so a test
 * can ask it questions that a routes file could never answer.
 */
class AttributeRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $app = new Application(CONFIG);
        $app->routes(Router::createRouteBuilder('/'));
    }

    public function testEveryRouteIsConnected(): void
    {
        $routes = [];
        foreach (Router::routes() as $route) {
            $methods = implode('|', (array)($route->defaults['_method'] ?? ['ANY']));
            $routes[] = sprintf('%s %s', $methods, $route->template);
        }
        sort($routes);

        $this->assertSame([
            'DELETE /gifts/{id}/reservation',
            'GET /',
            'GET /api/gifts',
            'GET /api/gifts/{id}',
            'GET /backend/exchanges',
            'GET /pages/*',
            'GET /santa/ideas',
            'GET /wishlists',
            'GET /wishlists/{id}',
            'POST /gifts/{id}/reservation',
            'POST /santa/draw',
            'POST /wishlists/{id}/gifts',
        ], $routes);
    }

    /**
     * An action without a route attribute cannot be reached in an application
     * that has no fallback routes. This test finds such actions.
     */
    public function testEveryPublicActionHasARoute(): void
    {
        $collection = AttributeResolver::collection();

        // The controllers come from the file system, not from the attribute
        // index: a controller without any attribute is not in the index.
        $controllers = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP . 'Controller'));
        foreach ($files as $file) {
            if (str_ends_with($file->getFilename(), 'Controller.php')) {
                $relative = substr($file->getPathname(), strlen(APP), -4);
                $controllers[] = 'App\\' . str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
            }
        }
        sort($controllers);
        $this->assertContains(ErrorController::class, $controllers);

        $unrouted = [];
        foreach ($controllers as $controller) {
            $reflection = new ReflectionClass($controller);
            if ($reflection->isAbstract()) {
                continue;
            }
            if ($collection->withClassName($controller)->withAttribute(Resource::class)->count() > 0) {
                // #[Resource] connects the REST actions by convention.
                continue;
            }
            $routed = [];
            $methodAttributes = $collection
                ->withClassName($controller)
                ->withTargetType(AttributeTargetType::METHOD);
            foreach ($methodAttributes as $info) {
                // #[Get], #[Post] and the other verbs extend Route.
                // #[Middleware] and #[Extensions] do not connect anything.
                if ($info->isInstanceOf(Route::class)) {
                    $routed[$info->target->name] = true;
                }
            }
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $declaredInApp = !$method->getDeclaringClass()->isInternal()
                    && $method->getDeclaringClass()->getName() === $controller;
                $isHook = method_exists(Controller::class, $method->getName());
                if ($declaredInApp && !$isHook && !isset($routed[$method->getName()])) {
                    $unrouted[] = $controller . '::' . $method->getName();
                }
            }
        }

        $this->assertSame([], $unrouted, 'These actions have no route attribute.');
    }
}
