<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * Exchange Entity
 *
 * @property string $id
 * @property string $name
 * @property int $budget_cents
 * @property \Cake\I18n\Date $draw_date
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 */
class Exchange extends Entity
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
        'name' => true,
        'budget_cents' => true,
        'draw_date' => true,
        'created' => true,
        'modified' => true,
    ];

    public protected(set) string $id;
    public protected(set) string $name;
    public protected(set) int $budget_cents;
    public protected(set) Date $draw_date;
    public protected(set) DateTime $created;
    public protected(set) DateTime $modified;
}
