<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * Wishlist Entity
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \App\Model\Entity\User $user
 * @property array<\App\Model\Entity\Gift> $gifts
 */
class Wishlist extends Entity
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
        'user_id' => true,
        'title' => true,
        'created' => true,
        'modified' => true,
        'user' => true,
        'gifts' => true,
    ];

    public protected(set) int $id;
    public protected(set) int $user_id;
    public protected(set) string $title;
    public protected(set) DateTime $created;
    public protected(set) DateTime $modified;
    public protected(set) ?User $user;
    public protected(set) ?array $gifts;
}
