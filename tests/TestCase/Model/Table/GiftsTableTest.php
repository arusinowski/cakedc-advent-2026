<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\GiftsTable;
use Cake\Database\Exception\DatabaseException;
use Cake\Database\Expression\QueryExpression;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;
use Cake\TestSuite\TestCase;
use InvalidArgumentException;

use function Cake\Database\Expression\between;
use function Cake\Database\Expression\equals;
use function Cake\Database\Expression\in;
use function Cake\Database\Expression\isNull;
use function Cake\Database\Expression\lessThanOrEquals;
use function Cake\Database\Expression\like;
use function Cake\Database\Expression\notIn;

/**
 * Finders written with predicate functions, and the SQL they produce.
 */
class GiftsTableTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts', 'app.Exchanges'];

    protected GiftsTable $Gifts;

    protected function setUp(): void
    {
        parent::setUp();
        /** @var \App\Model\Table\GiftsTable $gifts */
        $gifts = $this->fetchTable('Gifts');
        $this->Gifts = $gifts;

        // A third gift, above the budget of the exchange, with a note to search in.
        $globe = $this->Gifts->newEntity([
            'title' => 'Snow globe',
            'price_cents' => 4200,
            'notes' => 'The one with the red sleigh inside.',
        ]);
        $globe->set('wishlist_id', 1);
        $this->Gifts->saveOrFail($globe);
    }

    /**
     * The WHERE clause of a query.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift> $query The query.
     * @return string
     */
    protected function where(SelectQuery $query): string
    {
        $sql = $query->sql();

        return substr($sql, (int)strpos($sql, 'WHERE'));
    }

    /**
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift> $query The query.
     * @return array<string>
     */
    protected function titles(SelectQuery $query): array
    {
        return $query->orderBy(['Gifts.id' => 'ASC'])->all()->extract('title')->toList();
    }

    public function testFindAvailable(): void
    {
        $query = $this->Gifts->find('available');

        $this->assertSame('WHERE (Gifts.reserved_by) IS NULL', $this->where($query));
        $this->assertSame(['Wool socks', 'Snow globe'], $this->titles($query));
    }

    public function testFindWithinBudget(): void
    {
        $query = $this->Gifts->find('withinBudget', max: 2500);

        $this->assertSame('WHERE Gifts.price_cents BETWEEN :c0 AND :c1', $this->where($query));
        $this->assertSame(['Wool socks', 'Sleigh bell'], $this->titles($query));
        $this->assertSame(['Sleigh bell'], $this->titles($this->Gifts->find('withinBudget', max: 3000, min: 2000)));
    }

    public function testFindSearchLooksInTitleAndNotesWithOnePredicate(): void
    {
        $query = $this->Gifts->find('search', term: 'red');

        $this->assertSame('WHERE (Gifts.title LIKE :c0 OR Gifts.notes LIKE :c1)', $this->where($query));
        $this->assertSame(['Wool socks', 'Snow globe'], $this->titles($query));
        $this->assertSame(['Sleigh bell'], $this->titles($this->Gifts->find('search', term: 'bell')));
    }

    public function testFindForExchangeStacksTwoFinders(): void
    {
        $exchange = $this->fetchTable('Exchanges')->find()->firstOrFail();

        $query = $this->Gifts->find('forExchange', exchange: $exchange);

        $this->assertSame(
            'WHERE ((Gifts.reserved_by) IS NULL AND Gifts.price_cents BETWEEN :c0 AND :c1)',
            $this->where($query),
        );
        $this->assertSame(['Wool socks'], $this->titles($query));
    }

    public function testAPredicateIsAValueThatSeveralQueriesReuse(): void
    {
        $affordable = lessThanOrEquals(2500);

        $gifts = $this->Gifts->find()->where(['Gifts.price_cents' => $affordable]);
        $exchanges = $this->fetchTable('Exchanges')->find()->where(['Exchanges.budget_cents' => $affordable]);

        $this->assertSame('WHERE Gifts.price_cents <= :c0', $this->where($gifts));
        $this->assertSame(2, $gifts->count());
        $this->assertSame(0, $exchanges->count());
    }

    public function testAPredicateAndAnOperatorKeyGiveTheSameSql(): void
    {
        $old = $this->Gifts->find()->where(['Gifts.price_cents <=' => 2500]);
        $new = $this->Gifts->find()->where(['Gifts.price_cents' => lessThanOrEquals(2500)]);

        $this->assertSame($old->sql(), $new->sql());
    }

    public function testOneQueryCanUseBothStylesInDifferentEntries(): void
    {
        $query = $this->Gifts->find()->where([
            'Gifts.price_cents <=' => 2500,
            'Gifts.reserved_by' => isNull(),
        ]);

        $this->assertSame('WHERE (Gifts.price_cents <= :c0 AND (Gifts.reserved_by) IS NULL)', $this->where($query));
        $this->assertSame(['Wool socks'], $this->titles($query));
    }

    public function testOneConditionCannotMixBothStyles(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains(
            'Condition key `Gifts.price_cents <=` cannot contain an operator when used with a predicate function. '
            . 'Use the field name as key and let the predicate supply the operator.',
        );
        $this->Gifts->find()->where(['Gifts.price_cents <=' => lessThanOrEquals(2500)]);
    }

    public function testAPredicateNeedsAFieldKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Predicate functions require a field-keyed condition.');
        $this->Gifts->find()->where([lessThanOrEquals(2500)]);
    }

    public function testEqualsNullBecomesIsNull(): void
    {
        $query = $this->Gifts->find()->where(['Gifts.reserved_by' => equals(null)]);

        $this->assertSame('WHERE (Gifts.reserved_by) IS NULL', $this->where($query));
    }

    public function testLikeNullIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains(
            'Expression `Gifts.title` has invalid `null` value. '
            . 'Use a null-aware predicate such as isNull() or equals().',
        );
        $this->Gifts->find()->where(['Gifts.title' => like(null)]);
    }

    public function testInAndNotIn(): void
    {
        $query = $this->Gifts->find()->where([
            'Gifts.wishlist_id' => in([1, 2]),
            'Gifts.id' => notIn([2]),
        ]);

        $this->assertSame('WHERE (Gifts.wishlist_id IN (:c0,:c1) AND Gifts.id NOT IN (:c2))', $this->where($query));
        $this->assertSame(['Wool socks', 'Snow globe'], $this->titles($query));
    }

    public function testInWithAnEmptyListFailsWhenTheQueryRuns(): void
    {
        $query = $this->Gifts->find()->where(['Gifts.wishlist_id' => in([])]);

        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessageIsOrContains('Impossible to generate condition with empty list of values for field');
        $query->all();
    }

    public function testThePredicateTakesTheTypeOfTheColumn(): void
    {
        $query = $this->Gifts->find()->where([
            'Gifts.created' => between(new DateTime('2026-12-01 00:00:00'), new DateTime('2026-12-01 23:59:59')),
        ]);
        $query->sql();

        $types = array_column($query->getValueBinder()->bindings(), 'type');
        $this->assertSame(['datetime', 'datetime'], $types);
        $this->assertSame(['Wool socks', 'Sleigh bell'], $this->titles($query));
    }

    public function testAValueOfTheWrongTypeIsRefusedBeforeItReachesTheDatabase(): void
    {
        $query = $this->Gifts->find()->where(['Gifts.price_cents' => lessThanOrEquals('cheap')]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Cannot convert value `cheap` of type `string` to int');
        $query->all();
    }

    public function testTheExpressionBuilderUsesTheSameNames(): void
    {
        $query = $this->Gifts->find()->where(
            fn(QueryExpression $exp) => $exp
                ->lessThanOrEquals('Gifts.price_cents', 2500)
                ->isNull('Gifts.reserved_by'),
        );

        $this->assertSame('WHERE (Gifts.price_cents <= :c0 AND (Gifts.reserved_by) IS NULL)', $this->where($query));
        $this->assertSame(['Wool socks'], $this->titles($query));
        $this->assertFalse(method_exists(QueryExpression::class, 'lte'), 'The short names are gone.');
        $this->assertFalse(method_exists(QueryExpression::class, 'eq'));
    }
}
