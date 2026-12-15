<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use Cake\TestSuite\TestCase;
use Cake\Utility\Text;

/**
 * UUID primary keys are version 7 in CakePHP 6: they start with a timestamp.
 */
class ExchangesTableTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Exchanges'];

    public function testANewExchangeGetsAVersion7Uuid(): void
    {
        $exchanges = $this->fetchTable('Exchanges');
        $exchange = $exchanges->newEntity([
            'name' => 'Stable Secret Santa',
            'budget_cents' => 2000,
            'draw_date' => '2026-12-20',
        ]);

        $exchanges->saveOrFail($exchange);

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $exchange->id,
        );
    }

    public function testUuidsSortByTheTimeTheyWereMade(): void
    {
        $first = Text::uuid();
        usleep(2000);
        $second = Text::uuid();

        $this->assertLessThan($second, $first);
    }
}
