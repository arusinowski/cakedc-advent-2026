<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Cache\Cache;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * @link \App\Controller\GiftsController
 */
class GiftsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts', 'app.WorkshopLogs'];

    protected function setUp(): void
    {
        parent::setUp();

        // The rate limiter counts requests in the default cache.
        Cache::clear('default');
    }

    public function testReserve(): void
    {
        $this->enableCsrfToken();
        $this->post('/gifts/1/reservation', ['user_id' => 2]);

        $this->assertRedirect('/wishlists/1');
        $this->assertFlashMessage('Wool socks is reserved. Keep it a secret!');
        $this->assertSame(2, $this->getTableLocator()->get('Gifts')->get(1)->reserved_by);
    }

    public function testReserveRunsTheAttributeListeners(): void
    {
        $this->enableCsrfToken();
        $this->post('/gifts/1/reservation', ['user_id' => 2]);

        $logs = $this->getTableLocator()->get('WorkshopLogs')->find()->all()->toList();
        $this->assertCount(1, $logs, 'One request registers each listener once.');
        $this->assertSame('Gift.reserved', $logs[0]->event);
        $this->assertSame('Gift "Wool socks" was reserved.', $logs[0]->message);
    }

    public function testReserveAGiftThatIsTaken(): void
    {
        $this->enableCsrfToken();
        $this->post('/gifts/2/reservation', ['user_id' => 1]);

        $this->assertRedirect('/wishlists/1');
        $this->assertFlashMessage('Sleigh bell is already reserved by another elf.');
        $this->assertSame(2, $this->getTableLocator()->get('Gifts')->get(2)->reserved_by);
        $this->assertSame(0, $this->getTableLocator()->get('WorkshopLogs')->find()->count());
    }

    public function testReserveForAnUnknownUserIsABadRequest(): void
    {
        $this->enableCsrfToken();
        $this->post('/gifts/1/reservation', ['user_id' => 99999]);

        $this->assertResponseCode(400);
        $this->assertNull($this->getTableLocator()->get('Gifts')->get(1)->reserved_by);
    }

    public function testReserveNeedsACsrfToken(): void
    {
        $this->post('/gifts/1/reservation', ['user_id' => 2]);

        $this->assertResponseCode(403);
        $this->assertNull($this->getTableLocator()->get('Gifts')->get(1)->reserved_by);
    }

    public function testTheMiddlewareAttributeAppliesTheRateLimit(): void
    {
        $this->enableCsrfToken();
        $this->post('/gifts/1/reservation', ['user_id' => 2]);

        $this->assertHeader('X-RateLimit-Limit', '10');
        $this->assertHeader('X-RateLimit-Remaining', '9');
    }

    public function testOtherControllersAreNotRateLimited(): void
    {
        $this->get('/wishlists/1');

        $this->assertResponseOk();
        $this->assertFalse($this->response->hasHeader('X-RateLimit-Limit'));
    }

    public function testReleaseUsesTheSameUrlWithTheDeleteMethod(): void
    {
        $this->enableCsrfToken();
        $this->delete('/gifts/2/reservation');

        $this->assertRedirect('/wishlists/1');
        $this->assertFlashMessage('Sleigh bell is available again.');
        $this->assertNull($this->getTableLocator()->get('Gifts')->get(2)->reserved_by);
    }

    public function testGetIsNotRouted(): void
    {
        $this->get('/gifts/1/reservation');

        $this->assertResponseCode(404);
    }
}
