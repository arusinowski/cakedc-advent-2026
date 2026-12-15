<?php
declare(strict_types=1);

namespace App\Notifier;

/**
 * Tells one person something.
 *
 * The application depends on this interface only. Which class sends the
 * message is decided in one place, the service provider.
 */
interface NotifierInterface
{
    /**
     * @param string $recipient The email address of the recipient.
     * @param string $subject The subject line.
     * @param string $message The text of the message.
     * @return void
     */
    public function notify(string $recipient, string $subject, string $message): void;
}
