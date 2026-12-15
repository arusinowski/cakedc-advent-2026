<?php
declare(strict_types=1);

namespace App\Model\Behavior;

use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Behavior;
use Cake\Utility\Text;

/**
 * Fills a slug field from another field before the entity is saved.
 *
 * The public slugify() method is reachable as `$table->slugify()` only when
 * the behavior is added with `['implementedMethods' => true]`. In CakePHP 6 a
 * table does not proxy behavior methods unless it is asked to.
 */
class SluggableBehavior extends Behavior
{
    /**
     * @var array<string, mixed>
     */
    protected array $defaultConfig = [
        'source' => 'title',
        'field' => 'slug',
    ];

    /**
     * Set the slug of a new entity, or of one whose source field changed.
     *
     * @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event The beforeSave event.
     * @param \Cake\Datasource\EntityInterface $entity The entity that is saved.
     * @return void
     */
    public function beforeSave(EventInterface $event, EntityInterface $entity): void
    {
        $source = $this->getConfig('source');
        if ($entity->isNew() || $entity->isDirty($source)) {
            $entity->set($this->getConfig('field'), $this->slugify((string)$entity->get($source)));
        }
    }

    /**
     * Turn a text into a lowercase, URL-safe slug.
     *
     * @param string $text The text to convert.
     * @return string
     */
    public function slugify(string $text): string
    {
        return strtolower(Text::slug($text));
    }
}
