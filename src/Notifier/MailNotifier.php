<?php
declare(strict_types=1);

namespace App\Notifier;

use Cake\Mailer\Mailer;

/**
 * Sends notifications as plain text emails.
 */
class MailNotifier implements NotifierInterface
{
    /**
     * @param \Cake\Mailer\Mailer $mailer Uses the `default` email profile.
     */
    public function __construct(private Mailer $mailer)
    {
    }

    /**
     * @inheritDoc
     */
    public function notify(string $recipient, string $subject, string $message): void
    {
        $this->mailer
            ->setTo($recipient)
            ->setSubject($subject)
            ->deliver($message);
    }
}
