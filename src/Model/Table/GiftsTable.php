<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Exchange;
use App\Model\Entity\Gift;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

use function Cake\Database\Expression\between;
use function Cake\Database\Expression\isNull;
use function Cake\Database\Expression\like;

/**
 * Gifts Model
 *
 * @property \App\Model\Table\WishlistsTable&\Cake\ORM\Association\BelongsTo $Wishlists
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Reservers
 * @method \App\Model\Entity\Gift newEmptyEntity()
 * @method \App\Model\Entity\Gift newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Gift> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Gift get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Gift findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Gift patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Gift> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Gift|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Gift saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Gift>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Gift>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Gift>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Gift> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Gift>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Gift>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Gift>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Gift> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class GiftsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('gifts');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Wishlists', [
            'foreignKey' => 'wishlist_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Reservers', [
            'className' => 'Users',
            'foreignKey' => 'reserved_by',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('title')
            ->maxLength('title', 150)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->url('url')
            ->allowEmptyString('url');

        $validator
            ->nonNegativeInteger('price_cents');

        $validator
            ->scalar('notes')
            ->maxLength('notes', 1000)
            ->allowEmptyString('notes');

        return $validator;
    }

    /**
     * Gifts that nobody has reserved yet.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift> $query The query to change.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift>
     */
    public function findAvailable(SelectQuery $query): SelectQuery
    {
        return $query->where(['Gifts.reserved_by' => isNull()]);
    }

    /**
     * Gifts with a price inside a range, both ends included.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift> $query The query to change.
     * @param int $max The highest price, in cents.
     * @param int $min The lowest price, in cents.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift>
     */
    public function findWithinBudget(SelectQuery $query, int $max, int $min = 0): SelectQuery
    {
        return $query->where(['Gifts.price_cents' => between($min, $max)]);
    }

    /**
     * Gifts whose title or notes contain a term.
     *
     * The predicate is an immutable value, so one instance serves both fields.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift> $query The query to change.
     * @param string $term The text to look for.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift>
     */
    public function findSearch(SelectQuery $query, string $term): SelectQuery
    {
        $contains = like('%' . $term . '%');

        return $query->where(['OR' => [
            'Gifts.title' => $contains,
            'Gifts.notes' => $contains,
        ]]);
    }

    /**
     * Gifts that a Secret Santa can still buy for an exchange: not reserved,
     * and not above the budget of the exchange.
     *
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift> $query The query to change.
     * @param \App\Model\Entity\Exchange $exchange The exchange that sets the budget.
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\Gift>
     */
    public function findForExchange(SelectQuery $query, Exchange $exchange): SelectQuery
    {
        return $query
            ->find('available')
            ->find('withinBudget', max: $exchange->budget_cents);
    }

    /**
     * Reserve a gift for an elf and announce it with the `Gift.reserved` event.
     *
     * The condition is part of the UPDATE, so of two requests that arrive at
     * the same moment only one changes the row.
     *
     * @param \App\Model\Entity\Gift $gift The gift to reserve.
     * @param int $userId The elf who reserves it.
     * @return bool False when somebody else already reserved the gift.
     */
    public function reserve(Gift $gift, int $userId): bool
    {
        $changed = $this->updateAll(
            ['reserved_by' => $userId],
            ['id' => $gift->id, 'reserved_by IS' => null],
        );
        if ($changed === 0) {
            return false;
        }
        $gift->set('reserved_by', $userId);
        $gift->setDirty('reserved_by', false);
        $this->dispatchEvent('Gift.reserved', ['gift' => $gift]);

        return true;
    }

    /**
     * Release a reserved gift and announce it with the `Gift.released` event.
     *
     * @param \App\Model\Entity\Gift $gift The gift to release.
     * @return bool False when the gift was not reserved.
     */
    public function release(Gift $gift): bool
    {
        if ($gift->reserved_by === null) {
            return false;
        }
        $gift->set('reserved_by', null);
        $this->saveOrFail($gift);
        $this->dispatchEvent('Gift.released', ['gift' => $gift]);

        return true;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['wishlist_id'], 'Wishlists'), ['errorField' => 'wishlist_id']);
        $rules->add($rules->existsIn(['reserved_by'], 'Reservers'), ['errorField' => 'reserved_by']);

        return $rules;
    }
}
