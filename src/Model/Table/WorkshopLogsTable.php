<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * WorkshopLogs Model
 *
 * @method \App\Model\Entity\WorkshopLog newEmptyEntity()
 * @method \App\Model\Entity\WorkshopLog newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\WorkshopLog> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\WorkshopLog get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\WorkshopLog findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\WorkshopLog patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\WorkshopLog> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\WorkshopLog|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\WorkshopLog saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\WorkshopLog>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\WorkshopLog>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\WorkshopLog>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\WorkshopLog> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\WorkshopLog>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\WorkshopLog>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\WorkshopLog>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\WorkshopLog> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class WorkshopLogsTable extends Table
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

        $this->setTable('workshop_logs');
        $this->setDisplayField('event');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
    }
}
