<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * User Entity
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property array<\App\Model\Entity\Wishlist> $wishlists
 */
class User extends Entity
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
        'email' => true,
        'created' => true,
        'modified' => true,
        'wishlists' => true,
    ];

    /**
     * Fields that are left out of JSON and array output.
     *
     * @var list<string>
     */
    protected array $hidden = ['email'];

    public protected(set) int $id;
    public protected(set) string $name;
    public protected(set) string $email;
    public protected(set) DateTime $created;
    public protected(set) DateTime $modified;
    public protected(set) ?array $wishlists;
}
