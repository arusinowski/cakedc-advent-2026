<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Core\Attribute\Configure;
use Cake\Http\Exception\ServiceUnavailableException;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Closes the Secret Santa pages on the days the workshop is busy delivering.
 *
 * The clock and the list of days are constructor arguments. The application
 * registers the middleware by class name, and the container creates it.
 */
class MaintenanceWindowMiddleware implements MiddlewareInterface
{
    /**
     * @param \Psr\Clock\ClockInterface $clock Tells the current time.
     * @param list<string> $closedDays Days of the year in `m-d` format, such as `12-24`.
     */
    public function __construct(
        private ClockInterface $clock,
        #[Configure('Santa.closedDays')]
        private array $closedDays,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (in_array($this->clock->now()->format('m-d'), $this->closedDays, true)) {
            throw new ServiceUnavailableException('The workshop is delivering gifts. Come back after Christmas.');
        }

        return $handler->handle($request);
    }
}
