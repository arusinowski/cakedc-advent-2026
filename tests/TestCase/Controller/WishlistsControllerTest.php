<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Routing\Router;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * @link \App\Controller\WishlistsController
 */
class WishlistsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts'];

    public function testIndexRendersHtml(): void
    {
        $this->get('/wishlists');

        $this->assertResponseOk();
        $this->assertContentType('text/html');
        $this->assertResponseContains('Jingle&#039;s wishlist');
        $this->assertResponseContains('href="/wishlists/1"');
    }

    public function testIndexRendersHtmlForABrowserAcceptHeader(): void
    {
        $this->configRequest([
            'headers' => ['Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        ]);
        $this->get('/wishlists');

        $this->assertResponseOk();
        $this->assertContentType('text/html');
    }

    public function testIndexRendersJsonForTheJsonExtension(): void
    {
        $this->get('/wishlists.json');

        $this->assertResponseOk();
        $this->assertContentType('application/json');
        $data = json_decode((string)$this->response->getBody(), true);
        $this->assertSame('Jingle\'s wishlist', $data['wishlists'][0]['title']);
        $this->assertSame('Jingle', $data['wishlists'][0]['user']['name']);
        $this->assertArrayNotHasKey('email', $data['wishlists'][0]['user']);
    }

    public function testViewPassesTheIdPlaceholderToTheAction(): void
    {
        $this->get('/wishlists/1.json');

        $this->assertResponseOk();
        $data = json_decode((string)$this->response->getBody(), true);
        $this->assertSame(1, $data['wishlist']['id']);
        $this->assertCount(2, $data['wishlist']['gifts']);
    }

    public function testViewRendersTheReservationForms(): void
    {
        $this->get('/wishlists/1');

        $this->assertResponseOk();
        $this->assertResponseContains('action="/gifts/1/reservation"');
        $this->assertResponseContains('Reserved by Twinkle.');
        $this->assertResponseContains('action="/wishlists/1/gifts"');
    }

    public function testViewDoesNotMatchANonNumericId(): void
    {
        $this->get('/wishlists/socks');

        $this->assertResponseCode(404);
    }

    public function testAddGift(): void
    {
        $this->enableCsrfToken();
        $this->post('/wishlists/1/gifts', [
            'title' => 'Candy cane',
            'url' => 'https://example.com/candy-cane',
            'price_cents' => 300,
        ]);

        $this->assertRedirect('/wishlists/1');
        $this->assertFlashMessage('Candy cane is on the wishlist.');
        $gift = $this->getTableLocator()->get('Gifts')->find()->where(['title' => 'Candy cane'])->firstOrFail();
        $this->assertSame(1, $gift->wishlist_id);
        $this->assertNull($gift->reserved_by);
    }

    public function testAddGiftCannotReserveTheGift(): void
    {
        $this->enableCsrfToken();
        $this->post('/wishlists/1/gifts', ['title' => 'Candy cane', 'price_cents' => 300, 'reserved_by' => 2]);

        $gift = $this->getTableLocator()->get('Gifts')->find()->where(['title' => 'Candy cane'])->firstOrFail();
        $this->assertNull($gift->reserved_by);
    }

    public function testAddGiftIgnoresFieldsThatAreNotPatchable(): void
    {
        $this->enableCsrfToken();
        $this->post('/wishlists/1/gifts', [
            'title' => 'Candy cane',
            'url' => 'example.com/candy',
            'price_cents' => '300',
            'wishlist_id' => 99,
            'reserved_by' => 2,
        ]);

        $gift = $this->getTableLocator()->get('Gifts')->find()->where(['title' => 'Candy cane'])->firstOrFail();
        $this->assertSame(1, $gift->wishlist_id, 'The wishlist comes from the URL.');
        $this->assertNull($gift->reserved_by);
        $this->assertSame(300, $gift->price_cents);
        $this->assertSame('https://example.com/candy', $gift->url, 'The set hook added the scheme.');
    }

    public function testAddGiftRejectsInvalidData(): void
    {
        $this->enableCsrfToken();
        $this->post('/wishlists/1/gifts', ['title' => '', 'price_cents' => -5]);

        $this->assertRedirect('/wishlists/1');
        $this->assertFlashMessage('The gift could not be added. Check the title, link and price.');
        $this->assertSame(2, $this->getTableLocator()->get('Gifts')->find()->count());
    }

    public function testAddGiftNeedsACsrfToken(): void
    {
        $this->post('/wishlists/1/gifts', ['title' => 'Candy cane']);

        $this->assertResponseCode(403);
    }

    public function testNamedRoutesUseTheScopeNamePrefix(): void
    {
        $this->get('/wishlists');

        $this->assertSame('/wishlists', Router::url(['_name' => 'wishlists:index']));
        $this->assertSame('/wishlists/7', Router::url(['_name' => 'wishlists:view', 'id' => 7]));
        $this->assertSame('/wishlists/7.json', Router::url(['_name' => 'wishlists:view', 'id' => 7, '_ext' => 'json']));
        $this->assertSame('/wishlists/7/gifts', Router::url(['_name' => 'wishlists:addGift', 'id' => 7]));
    }
}
