<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Entity;

use App\Model\Entity\Gift;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use Closure;
use Error;
use ReflectionProperty;
use TypeError;

/**
 * Typed entity properties, property hooks and the rules that come with them.
 */
class GiftTest extends TestCase
{
    /**
     * @var array<string>
     */
    protected array $fixtures = ['app.Users', 'app.Wishlists', 'app.Gifts'];

    public function testColumnsAreTypedProperties(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $this->assertSame(1500, $gift->price_cents);
        $this->assertNull($gift->reserved_by);
        $this->assertInstanceOf(DateTime::class, $gift->created);
        $this->assertSame('int', (string)new ReflectionProperty(Gift::class, 'price_cents')->getType());
    }

    public function testAWriteFromOutsideTheEntityIsRefused(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $this->expectException(Error::class);
        $this->expectExceptionMessageIsOrContains('Cannot modify protected(set) property App\Model\Entity\Gift::$title');
        /** @phpstan-ignore-next-line */
        $gift->title = 'Silk socks';
    }

    public function testSetTracksTheChange(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $gift->set('title', 'Silk socks');

        $this->assertSame('Silk socks', $gift->title);
        $this->assertTrue($gift->isDirty('title'));
        $this->assertSame('Wool socks', $gift->getOriginal('title'));
    }

    public function testAnEntityMethodThatUsesSetIsTrackedAndSaved(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->get(1);

        $gift->discount(20);

        $this->assertSame(1200, $gift->price_cents);
        $this->assertSame(
            ['price_cents'],
            $gift->getDirty(),
            'discount() must change the price with set(), or the entity does not know about it.',
        );
        $this->assertSame(1500, $gift->getOriginal('price_cents'));
        $gifts->saveOrFail($gift);
        $this->assertSame(1200, $gifts->get(1)->price_cents);
    }

    public function testADirectWriteInsideTheEntityIsNotTrackedAndNotSaved(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->get(1);

        // The same as `$this->title = 'Silk socks';` in a method of the entity.
        Closure::bind(function (): void {
            $this->title = 'Silk socks';
        }, $gift, Gift::class)();

        $this->assertSame('Silk socks', $gift->title);
        $this->assertFalse($gift->isDirty('title'));
        $this->assertNotFalse($gifts->save($gift), 'save() reports success.');
        $this->assertSame('Wool socks', $gifts->get(1)->title, 'The database still has the old title.');
    }

    public function testTheSetHookCleansTheUrl(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->get(1);

        // Request data: the validator accepts a link without a scheme, the hook adds one.
        $gifts->patchEntity($gift, ['url' => 'example.com/silk-socks']);
        $this->assertFalse($gift->hasErrors());
        $this->assertSame('https://example.com/silk-socks', $gift->url);

        // Application code: set() runs the same hook.
        $gift->set('url', '  http://example.com/a ');
        $this->assertSame('http://example.com/a', $gift->url);

        $gift->set('url', '   ');
        $this->assertNull($gift->url);

        // A link that already has a scheme is kept as it is.
        $gift->set('url', 'ftp://example.com/list.txt');
        $this->assertSame('ftp://example.com/list.txt', $gift->url);
    }

    public function testValidationRunsBeforeTheSetHook(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->patchEntity($gifts->get(1), ['url' => '  example.com/a ']);

        $this->assertSame(['url'], array_keys($gift->getErrors()));
        $this->assertSame('https://example.com/socks', $gift->url, 'The hook never saw the value.');
    }

    public function testTheSetHookDoesNotRunWhenARowIsHydrated(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gifts->updateAll(['url' => '  example.com/raw '], ['id' => 1]);

        $gift = $gifts->get(1);

        $this->assertSame('  example.com/raw ', $gift->url);
        $this->assertFalse($gift->isDirty());
    }

    public function testComputedPropertiesReplaceAccessorMethods(): void
    {
        $gifts = $this->fetchTable('Gifts');

        $this->assertSame('15.00', $gifts->get(1)->price_label);
        $this->assertFalse($gifts->get(1)->is_reserved);
        $this->assertTrue($gifts->get(2)->is_reserved);

        $data = $gifts->get(2)->toArray();
        $this->assertSame('25.00', $data['price_label']);
        $this->assertTrue($data['is_reserved']);
    }

    public function testRequestDataIsCastBeforeItReachesTheProperty(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->patchEntity($gifts->get(1), ['price_cents' => '1999']);

        $this->assertSame(1999, $gift->price_cents);
        $this->assertFalse($gift->hasErrors());
    }

    public function testInvalidRequestDataIsAValidationErrorNotATypeError(): void
    {
        $gifts = $this->fetchTable('Gifts');
        $gift = $gifts->patchEntity($gifts->get(1), ['price_cents' => 'a lot', 'title' => '']);

        $this->assertSame(['title', 'price_cents'], array_keys($gift->getErrors()));
        $this->assertSame(1500, $gift->price_cents);
        $this->assertSame('Wool socks', $gift->title);
    }

    public function testWithoutAValidationRuleInvalidRequestDataIsATypeError(): void
    {
        $gifts = $this->fetchTable('Gifts');

        // The integer type turns 'a lot' into null, and the property is not nullable.
        $this->expectException(TypeError::class);
        $gifts->patchEntity($gifts->get(1), ['price_cents' => 'a lot'], ['validate' => false]);
    }

    public function testSetWithAWrongTypeThrows(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $this->expectException(TypeError::class);
        $this->expectExceptionMessageIsOrContains('Cannot assign string to property App\Model\Entity\Gift::$price_cents of type int');
        $gift->set('price_cents', '1999');
    }

    public function testAPropertyWithoutAValueCannotBeReadDirectly(): void
    {
        $gift = new Gift();

        $this->assertFalse($gift->has('title'));
        $this->assertNull($gift->get('title'));
        $this->assertSame('0.00', $gift->price_label);

        $this->expectException(Error::class);
        $this->expectExceptionMessageIsOrContains('Typed property App\Model\Entity\Gift::$title must not be accessed before initialization');
        $gift->title;
    }

    public function testAColumnThatWasNotSelectedIsNotInitialized(): void
    {
        $gift = $this->fetchTable('Gifts')->find()->select(['id', 'title'])->firstOrFail();

        $this->assertSame('Wool socks', $gift->title);
        $this->assertFalse($gift->has('price_cents'));

        $this->expectException(Error::class);
        $gift->price_cents;
    }

    public function testAFieldWithoutAPropertyIsADynamicField(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $gift->set('wrapping', 'red paper');

        $this->assertSame('red paper', $gift->wrapping);
        $this->assertArrayHasKey('wrapping', $gift->toArray());
        $this->assertFalse(property_exists($gift, 'wrapping'));
    }

    public function testSetTakesOneFieldAndPatchTakesMany(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $gift->patch(['title' => 'Silk socks', 'price_cents' => 1800]);
        $this->assertSame(['title', 'price_cents'], $gift->getDirty());

        $this->expectException(TypeError::class);
        /** @phpstan-ignore-next-line */
        $gift->set(['title' => 'Silk socks']);
    }

    public function testPatchIsGuardedAndSetIsNot(): void
    {
        $gift = $this->fetchTable('Gifts')->get(1);

        $gift->patch(['title' => 'Silk socks', 'reserved_by' => 2, 'wishlist_id' => 99]);

        $this->assertSame('Silk socks', $gift->title);
        $this->assertNull($gift->reserved_by);
        $this->assertSame(1, $gift->wishlist_id);
        $this->assertFalse($gift->isPatchable('reserved_by'));

        $gift->set('reserved_by', 2);
        $this->assertSame(2, $gift->reserved_by);
    }

    public function testALeftoverAccessibleArrayIsIgnored(): void
    {
        $entity = new class extends Entity {
            /**
             * The CakePHP 5 name. CakePHP 6 does not read it.
             *
             * @var array<string, bool>
             */
            // phpcs:ignore PSR2.Classes.PropertyDeclaration.Underscore
            protected array $_accessible = ['title' => true];
        };

        $entity->patch(['title' => 'Socks', 'is_admin' => true]);

        $this->assertSame(['*' => true], $entity->getPatchable());
        $this->assertTrue($entity->get('is_admin'), 'Every field is patchable when $patchable is not set.');
    }
}
