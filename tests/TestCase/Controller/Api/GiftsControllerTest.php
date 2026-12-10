<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Api;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * @link \App\Controller\Api\GiftsController
 */
class GiftsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts'];

    public function testIndex(): void
    {
        $this->get('/api/gifts.json');

        $this->assertResponseOk();
        $this->assertContentType('application/json');
        $data = json_decode((string)$this->response->getBody(), true);
        $this->assertSame(['Wool socks', 'Sleigh bell'], array_column($data['gifts'], 'title'));
    }

    public function testIndexWithoutExtensionIsJsonToo(): void
    {
        $this->get('/api/gifts');

        $this->assertResponseOk();
        $this->assertContentType('application/json');
    }

    public function testView(): void
    {
        $this->get('/api/gifts/2.json');

        $this->assertResponseOk();
        $data = json_decode((string)$this->response->getBody(), true);
        $this->assertSame('Sleigh bell', $data['gift']['title']);
        $this->assertSame('Jingle\'s wishlist', $data['gift']['wishlist']['title']);
    }

    public function testClosureMiddlewareAddsTheHeader(): void
    {
        $this->get('/api/gifts.json');

        $this->assertHeader('X-Workshop-Api', '1');
    }

    public function testTheHeaderIsOnlyOnApiRoutes(): void
    {
        $this->get('/wishlists.json');

        $this->assertResponseOk();
        $this->assertFalse($this->response->hasHeader('X-Workshop-Api'));
    }

    public function testThePrefixComesFromTheNamespace(): void
    {
        $this->get('/api/gifts.json');

        $this->assertSame('Api', $this->controller->getRequest()->getParam('prefix'));
        $this->assertSame('Gifts', $this->controller->getRequest()->getParam('controller'));
    }

    public function testOnlyIndexAndViewAreConnected(): void
    {
        $this->post('/api/gifts.json', ['title' => 'Coal']);
        $this->assertResponseCode(404);

        $this->delete('/api/gifts/1.json');
        $this->assertResponseCode(404);
    }
}
