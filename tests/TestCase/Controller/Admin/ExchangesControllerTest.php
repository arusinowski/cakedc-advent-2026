<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Admin;

use Cake\Routing\Router;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * @link \App\Controller\Admin\ExchangesController
 */
class ExchangesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = ['app.Exchanges'];

    public function testIndexLivesUnderTheBackendPath(): void
    {
        $this->get('/backend/exchanges');

        $this->assertResponseOk();
        $this->assertResponseContains('Workshop Secret Santa 2026');
        $this->assertResponseContains('2026-12-15');
        $this->assertSame('Admin', $this->controller->getRequest()->getParam('prefix'));
        $this->assertSame('/backend/exchanges', Router::url(['_name' => 'admin:exchanges:index']));
    }

    public function testTheNamespacePathIsNotConnected(): void
    {
        $this->get('/admin/exchanges');

        $this->assertResponseCode(404);
    }
}
