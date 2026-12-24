<?php

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Blueprint;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

pest()->uses(TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function App(): Kirby
{
    Kirby::$enableWhoops = false;

    return new Kirby([
        'roots' => [
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__),
            'test' => $tests = $base.'/tests',
            'blueprints' => $tests.'/blueprints',
        ],
    ]);
}

// Kirby 4 and 5 keep loaded blueprints in a static cache shared by every
// app in the process; Kirby 6 clears it whenever a new app is created
function resetBlueprints(): void
{
    if (! method_exists('Kirby\\Blueprint\\Blueprint', 'reset')) {
        Blueprint::$loaded = [];
    }
}

function AppWithUser(string $role): Kirby
{
    Kirby::$enableWhoops = false;

    return new Kirby([
        'roots' => [
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__),
            'blueprints' => $base.'/tests/blueprints',
            'roles' => $base.'/tests/fixtures/roles',
            'plugins' => $base.'/tests/fixtures/plugins',
            'accounts' => $base.'/tests/fixtures/accounts',
        ],
        'options' => [
            'debug' => true,
        ],
        'user' => "{$role}@example.com",
    ]);
}

function MultilangAppWithUser(string $role): Kirby
{
    Kirby::$enableWhoops = false;

    resetBlueprints();

    return new Kirby([
        'roots' => [
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__),
            'blueprints' => $base.'/tests/fixtures/multilang',
            'roles' => $base.'/tests/fixtures/roles',
            'accounts' => $base.'/tests/fixtures/accounts',
            'plugins' => $base.'/tests/fixtures/plugins',
        ],
        'options' => [
            'languages' => true,
        ],
        'languages' => [
            ['code' => 'en', 'name' => 'English', 'default' => true],
            ['code' => 'de', 'name' => 'Deutsch'],
        ],
        'site' => [
            'children' => [
                ['slug' => 'article', 'template' => 'article'],
            ],
        ],
        'user' => "{$role}@example.com",
    ]);
}

function AppWithPolicies(?string $user = null): Kirby
{
    Kirby::$enableWhoops = false;

    resetBlueprints();

    return new Kirby([
        'roots' => [
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__),
            'blueprints' => $base.'/tests/fixtures/policies',
            'roles' => $base.'/tests/fixtures/roles',
            'accounts' => $base.'/tests/fixtures/accounts',
            'plugins' => $base.'/tests/fixtures/plugins',
        ],
        'user' => $user,
    ]);
}

function AppAs(string $root, string $user, ?string $blueprints = null): Kirby
{
    Kirby::$enableWhoops = false;

    resetBlueprints();

    $kirby = new Kirby([
        'roots' => [
            'index' => $root,
            'base' => $base = dirname(__DIR__),
            'content' => $root.'/content',
            'accounts' => $root.'/accounts',
            'sessions' => $root.'/sessions',
            'blueprints' => $blueprints ?? $base.'/tests/blueprints',
            'roles' => $base.'/tests/blueprints/users',
            'plugins' => $base.'/tests/fixtures/plugins',
        ],
    ]);

    $kirby->impersonate($user);

    return $kirby;
}
