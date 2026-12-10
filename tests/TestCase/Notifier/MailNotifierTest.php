<?php
declare(strict_types=1);

namespace App\Test\TestCase\Notifier;

use App\Application;
use App\Notifier\MailNotifier;
use App\Notifier\NotifierInterface;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestCase;

/**
 * The real notifier, built by the container, with the test email transport.
 */
class MailNotifierTest extends TestCase
{
    use EmailTrait;

    public function testTheContainerBuildsTheNotifierWithItsMailer(): void
    {
        $notifier = new Application(CONFIG)->getContainer()->get(NotifierInterface::class);
        $this->assertInstanceOf(MailNotifier::class, $notifier);

        $notifier->notify('jingle@workshop.test', 'Your Secret Santa match', 'You are the Secret Santa of Twinkle.');

        $this->assertMailCount(1);
        $this->assertMailSentTo('jingle@workshop.test');
        $this->assertMailSubjectContains('Your Secret Santa match');
        $this->assertMailContains('You are the Secret Santa of Twinkle.');
    }
}
