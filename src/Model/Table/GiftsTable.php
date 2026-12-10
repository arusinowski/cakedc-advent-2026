<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Gift;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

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

        return $validator;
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
