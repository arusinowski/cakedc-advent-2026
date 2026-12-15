<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * The external idea service did not give a usable answer.
 */
class GiftIdeasUnavailableException extends RuntimeException
{
}
