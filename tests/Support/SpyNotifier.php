<?php
declare(strict_types=1);

namespace App\Test\Support;

use App\Notifier\NotifierInterface;

/**
 * A notifier that sends nothing and remembers everything.
 */
class SpyNotifier implements NotifierInterface
{
    /**
     * @var array<string, string> The message for each recipient.
     */
    public array $sent = [];

    /**
     * @inheritDoc
     */
    public function notify(string $recipient, string $subject, string $message): void
    {
        $this->sent[$recipient] = $message;
    }
}
