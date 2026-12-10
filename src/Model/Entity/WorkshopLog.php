<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * WorkshopLog Entity
 *
 * @property int $id
 * @property string $event
 * @property string $message
 * @property \Cake\I18n\DateTime $created
 */
class WorkshopLog extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $patchable = [
        'event' => true,
        'message' => true,
        'created' => true,
    ];

    public protected(set) int $id;
    public protected(set) string $event;
    public protected(set) string $message;
    public protected(set) DateTime $created;
}
