<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * Gift Entity
 *
 * @property int $id
 * @property int $wishlist_id
 * @property string $title
 * @property string|null $url
 * @property int $price_cents
 * @property int|null $reserved_by
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \App\Model\Entity\Wishlist $wishlist
 */
class Gift extends Entity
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
        'wishlist_id' => true,
        'title' => true,
        'url' => true,
        'price_cents' => true,
        'reserved_by' => true,
        'created' => true,
        'modified' => true,
        'wishlist' => true,
    ];

    public protected(set) int $id;
    public protected(set) int $wishlist_id;
    public protected(set) string $title;
    public protected(set) ?string $url;
    public protected(set) int $price_cents;
    public protected(set) ?int $reserved_by;
    public protected(set) DateTime $created;
    public protected(set) DateTime $modified;
    public protected(set) ?Wishlist $wishlist;
}
