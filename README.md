# Santa's Workshop: a CakePHP 6 demo application

The example application for the CakeDC Advent 2026 series "CakePHP 6 in Santa's Workshop".
Elves keep wishlists, reserve gifts for each other and plan a Secret Santa exchange.

CakePHP 6.0 is not released yet. This application runs on the `6.x` development branch
of `cakephp/cakephp`, locked at commit `35d9e85` (2026-12-10). APIs can still change before the release.

## The series

| Part | Article | Topics |
|---|---|---|
| 1 | Routes and Events Where Your Code Lives | Attribute routing, the Attribute Resolver, `#[EventListener]` |
| 2 | Typed Entities and Expressive Queries | Typed entity properties, property hooks, `$patchable`, predicate functions, UUID v7, opt-in behavior methods |
| 3 | Dependency Injection That Wires Itself | Coming soon |

## Requirements

- [DDEV](https://ddev.com) 1.25 or newer. It provides PHP 8.5, which CakePHP 6 requires.
- No database server. The application uses SQLite.

## Setup

```bash
ddev start
ddev composer install
ddev exec bin/cake migrations migrate
ddev exec bin/cake seeds run Workshop
ddev launch /wishlists
```

`composer install` applies one patch to `cakephp/migrations` (see `patches/`). The plugin's `6.x` branch still
calls `ConsoleIo::err()`, which CakePHP 6 removed.

## Where to look

| What | Where |
|---|---|
| Routes on HTML actions, JSON extension | `src/Controller/WishlistsController.php` |
| Two HTTP methods on one URL, named middleware | `src/Controller/GiftsController.php` |
| REST resource | `src/Controller/Api/GiftsController.php` |
| Inherited route attributes, inline closure middleware | `src/Controller/Api/ApiController.php` |
| Prefix with its own path | `src/Controller/Admin/ExchangesController.php` |
| Connecting attribute routes and listeners | `src/Application.php` |
| Listeners that subscribe with attributes | `src/Event/Listener/` |
| Resolver configuration | `config/app.php`, key `AttributeResolver` |
| Typed properties, a `set` hook, computed properties | `src/Model/Entity/Gift.php` |
| Finders written with predicate functions | `src/Model/Table/GiftsTable.php` |
| Filters that stack finders | `src/Controller/Api/GiftsController.php`, `index()` |
| `patch()` for request data, `set()` for application data | `src/Controller/WishlistsController.php`, `addGift()` |
| A behavior whose method the table opts in to | `src/Model/Behavior/SluggableBehavior.php`, `src/Model/Table/WishlistsTable.php` |
| The rules of typed entities, as tests | `tests/TestCase/Model/Entity/GiftTest.php` |
| Generated SQL and predicate errors, as tests | `tests/TestCase/Model/Table/GiftsTableTest.php` |

## Useful commands

```bash
ddev exec bin/cake routes
ddev exec bin/cake attributes list
ddev exec bin/cake attributes list --config listeners
curl -s 'https://cakedc-advent-2026.ddev.site/api/gifts.json?q=red&max_cents=3000&available=1'
ddev exec vendor/bin/phpunit
ddev exec vendor/bin/phpcs
```

The test suite passes on PHP 8.5 and PHP 8.6.
