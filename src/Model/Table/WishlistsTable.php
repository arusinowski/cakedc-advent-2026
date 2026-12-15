<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;

/**
 * Wishlists Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\GiftsTable&\Cake\ORM\Association\HasMany $Gifts
 * @method \App\Model\Entity\Wishlist newEmptyEntity()
 * @method \App\Model\Entity\Wishlist newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Wishlist> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Wishlist get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Wishlist findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Wishlist patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Wishlist> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Wishlist|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Wishlist saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Wishlist>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Wishlist>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Wishlist>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Wishlist> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Wishlist>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Wishlist>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Wishlist>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Wishlist> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class WishlistsTable extends Table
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

        $this->setTable('wishlists');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
        // Behavior methods are not proxied by default in CakePHP 6. This opts in to $this->slugify().
        $this->addBehavior('Sluggable', ['implementedMethods' => true]);

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Gifts', [
            'foreignKey' => 'wishlist_id',
        ]);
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
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
