<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     3.3.0
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App;

use App\Event\ExchangeAuditListener;
use App\Middleware\MaintenanceWindowMiddleware;
use App\ServiceProvider\SantaServiceProvider;
use Cake\Container\ContainerInterface;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Event\AttributeEventListenerConnector;
use Cake\Event\EventManagerInterface;
use Cake\Http\BaseApplication;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\Middleware\HostHeaderMiddleware;
use Cake\Http\Middleware\RateLimitMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\ORM\Locator\TableContainer;
use Cake\ORM\Locator\TableLocator;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Cake\Routing\RouteBuilder;

/**
 * Application setup class.
 *
 * This defines the bootstrapping logic and middleware layers you
 * want to use in your application.
 */
class Application extends BaseApplication
{
    /**
     * Load all the application configuration and bootstrap logic.
     *
     * @return void
     */
    public function bootstrap(): void
    {
        // By default, does not allow fallback classes. This comes before
        // parent::bootstrap(), which builds the event listeners: a listener
        // that receives a table must get it from this locator.
        FactoryLocator::add(
            'Table',
            (new TableLocator())->allowFallbackClass(false),
        );

        // Call parent to load bootstrap from files.
        parent::bootstrap();
    }

    /**
     * Setup the middleware queue your application will use.
     *
     * @param \Cake\Http\MiddlewareQueue $middlewareQueue The middleware queue to setup.
     * @return \Cake\Http\MiddlewareQueue The updated middleware queue.
     */
    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue
            // Catch any exceptions in the lower layers,
            // and make an error page/response
            ->add(new ErrorHandlerMiddleware(Configure::read('Error'), $this))

            // Validate the request host before serving assets or routing.
            // Uses App.trustedHostPatterns, or the host of App.fullBaseUrl.
            ->add(new HostHeaderMiddleware())

            // Handle plugin/theme assets like CakePHP normally does.
            ->add(new AssetMiddleware([
                'cacheTime' => Configure::read('Asset.cacheTime'),
            ]))

            // Add routing middleware.
            // If you have a large number of routes connected, turning on routes
            // caching in production could improve performance.
            // See https://github.com/CakeDC/cakephp-cached-routing
            ->add(new RoutingMiddleware($this))

            // Parse various types of encoded request bodies so that they are
            // available as array through $request->getData()
            // https://book.cakephp.org/6.x/controllers/middleware.html#body-parser-middleware
            ->add(new BodyParserMiddleware())

            // Cross Site Request Forgery (CSRF) Protection Middleware
            // https://book.cakephp.org/6.x/security/csrf.html#cross-site-request-forgery-csrf-middleware
            ->add(new CsrfProtectionMiddleware([
                'httponly' => true,
            ]));

        return $middlewareQueue;
    }

    /**
     * Connect routes declared on controller actions using PHP attributes.
     *
     * This application has no config/routes.php. Every route is declared
     * on the controller action that handles it.
     *
     * @param \Cake\Routing\RouteBuilder $routes The route builder.
     * @return void
     * @link https://book.cakephp.org/6.x/development/attribute-routing.html
     */
    public function routes(RouteBuilder $routes): void
    {
        // Loads config/routes.php when the file exists. The file is optional in CakePHP 6.
        parent::routes($routes);

        // Middleware that controllers can apply by name with #[Middleware('throttle')].
        $routes->registerMiddleware('throttle', new RateLimitMiddleware([
            'limit' => 10,
            'window' => 60,
        ]));

        // A class name instead of an object: the container creates the middleware
        // when a route needs it, and injects its constructor arguments.
        $routes->registerMiddleware('workshop-open', MaintenanceWindowMiddleware::class);

        $routes->connectAttributes();
    }

    /**
     * Register application container services.
     *
     * @param \Cake\Container\ContainerInterface $container The Container to update.
     * @return void
     * @link https://book.cakephp.org/6.x/development/dependency-injection.html#dependency-injection
     */
    public function services(ContainerInterface $container): void
    {
        // Tables come from the table locator. Auto-wiring answers for every class
        // that exists, so the TableContainer has to come before it.
        $container->disableAutoWiring()
            ->delegate(new TableContainer())
            ->enableAutoWiring();

        // Auto-wiring builds every other concrete class, so none is listed here.
        // The provider says which classes stand behind the interfaces.
        $container->addServiceProvider(new SantaServiceProvider());
    }

    /**
     * Listeners that implement EventListenerInterface. The container creates them.
     *
     * @return list<class-string<\Cake\Event\EventListenerInterface>>
     */
    public function eventListeners(): array
    {
        return [ExchangeAuditListener::class];
    }

    /**
     * Register the event listeners that declare their subscriptions
     * with the #[EventListener] attribute.
     *
     * The container creates the listeners, so they can use constructor injection.
     *
     * @param \Cake\Event\EventManagerInterface $eventManager
     * @return \Cake\Event\EventManagerInterface
     * @link https://book.cakephp.org/6.x/core-libraries/events.html#registering-listeners-with-attributes
     */
    public function events(EventManagerInterface $eventManager): EventManagerInterface
    {
        $connector = new AttributeEventListenerConnector(
            $eventManager,
            listenerResolver: $this->getContainer()->get(...),
        );
        $connector->connect('listeners');

        return $eventManager;
    }
}
