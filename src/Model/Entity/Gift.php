<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * A gift on a wishlist.
 *
 * Every column is a typed property, so no `@property` annotations are needed.
 * `protected(set)` makes a field readable everywhere and writable only from
 * inside the entity, which means through set(), patch() and the ORM.
 */
class Gift extends Entity
{
    /**
     * Fields that request data may set through newEntity() and patchEntity().
     *
     * The wishlist and the reservation are not in the list: the application
     * sets them itself, with set().
     *
     * @var array<string, bool>
     */
    protected array $patchable = [
        'title' => true,
        'url' => true,
        'price_cents' => true,
        'notes' => true,
    ];

    /**
     * Computed properties that toArray() and JSON output include.
     *
     * @var array<string>
     */
    protected array $virtual = ['price_label', 'is_reserved'];

    public protected(set) int $id;
    public protected(set) int $wishlist_id;
    public protected(set) string $title;

    /**
     * The set hook cleans the link on every write that goes through the entity.
     * It does not run when the ORM hydrates a row from the database.
     *
     * phpcs is switched off around property hooks: PHP_CodeSniffer 4.0 with the
     * CakePHP ruleset reads the hook body as property declarations.
     */
    // phpcs:disable
    public protected(set) ?string $url {
        set(?string $value) {
            $value = trim((string)$value);
            if ($value === '') {
                $this->url = null;

                return;
            }
            $this->url = preg_match('#^[a-z][a-z0-9+.-]*://#i', $value) ? $value : 'https://' . $value;
        }
    }
    // phpcs:enable

    public protected(set) int $price_cents;
    public protected(set) ?string $notes;
    public protected(set) ?int $reserved_by;
    public protected(set) DateTime $created;
    public protected(set) DateTime $modified;
    public protected(set) ?Wishlist $wishlist;

    /**
     * The price as text, for example "15.00". A virtual property: it has no column.
     */
    // phpcs:disable
    public string $price_label {
        get => number_format(($this->price_cents ?? 0) / 100, 2, '.', '');
    }

    /**
     * Whether an elf has reserved the gift.
     */
    public bool $is_reserved {
        get => ($this->reserved_by ?? null) !== null;
    }
    // phpcs:enable

    /**
     * Lower the price by a percentage.
     *
     * The change goes through set(), so the entity knows that `price_cents`
     * is dirty and keeps the original value.
     *
     * @param int $percent A value from 1 to 100.
     * @return void
     */
    public function discount(int $percent): void
    {
        $this->set('price_cents', intdiv($this->price_cents * (100 - $percent), 100));
    }
}
