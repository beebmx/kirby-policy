<?php

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Blueprint;
use Kirby\Cms\Page;
use Kirby\Exception\NotFoundException;
use Kirby\Toolkit\I18n;

function AppWithUser(string $role): Kirby
{
    Kirby::$enableWhoops = false;

    return new Kirby([
        'roots' => [
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__, 2),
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

// Kirby loads the plugins only once per process, so this test must run first
it('resolves roles after other plugins register their permissions and translations', function () {
    $deprecations = [];

    set_error_handler(function (int $errno, string $message) use (&$deprecations) {
        $deprecations[] = $message;

        return true;
    }, E_USER_DEPRECATED);

    try {
        $kirby = AppWithUser('editor');
    } finally {
        restore_error_handler();
    }

    expect($kirby->plugin('beebmx/policy'))->not->toBeNull()
        ->and($deprecations)->toBeEmpty()
        ->and($kirby->user()->role()->permissions()->for('tests.plugin', 'access'))->toBeFalse()
        ->and(I18n::translate('tests.plugin.label', locale: 'en'))->toBe('Plugin label')
        ->and(I18n::translate('tests.plugin.label', locale: 'de'))->toBe('Plugin-Beschriftung');
});

it('registers the policy blueprints once plugins are loaded', function (string $role) {
    $kirby = AppWithUser($role);
    $blueprint = $kirby->extension('blueprints', 'pages/admin')();

    expect($blueprint)
        ->toBeArray()
        ->toHaveKey('title', 'Admin page');

    expect(isset($blueprint['columns']['main']['sections']['fields']['fields']['private']))
        ->toBe($role === 'admin');
})->with(['admin', 'editor']);

it('uses the default blueprint without a logged in user', function () {
    $kirby = App();

    expect(fn () => $kirby->extension('blueprints', 'pages/admin')())
        ->toThrow(NotFoundException::class)
        ->and(Page::factory(['slug' => 'test', 'template' => 'admin'])->blueprint()->name())
        ->toBe('pages/default');
});

function MultilangAppWithUser(string $role): Kirby
{
    Kirby::$enableWhoops = false;

    // Kirby 4 and 5 keep loaded blueprints in a static cache shared by every
    // app in the process; Kirby 6 clears it whenever a new app is created
    if (! method_exists('Kirby\\Blueprint\\Blueprint', 'reset')) {
        Blueprint::$loaded = [];
    }

    return new Kirby([
        'roots' => [
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__, 2),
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

it('applies policies to translated blueprints on multi-language sites', function (string $role, string $language, array $expected) {
    $kirby = MultilangAppWithUser($role);
    $kirby->setCurrentLanguage($language);
    $kirby->setCurrentTranslation($language);

    $blueprint = $kirby->page('article')->blueprint();
    $labels = array_map(
        fn (array $field) => I18n::translate($field['label'], $field['label']),
        $blueprint->fields()
    );

    expect($kirby->multilang())->toBeTrue()
        ->and($blueprint->title())->toBe($expected['title'])
        ->and($labels)->toBe($expected['labels']);
})->with([
    'admin in English' => ['admin', 'en', [
        'title' => 'Article',
        'labels' => ['summary' => 'Summary', 'internal' => 'Internal notes', 'seo' => 'Plugin label'],
    ]],
    'admin in German' => ['admin', 'de', [
        'title' => 'Artikel',
        'labels' => ['summary' => 'Zusammenfassung', 'internal' => 'Interne Notizen', 'seo' => 'Plugin-Beschriftung'],
    ]],
    'editor in English' => ['editor', 'en', [
        'title' => 'Article',
        'labels' => ['summary' => 'Summary', 'seo' => 'Plugin label'],
    ]],
    'editor in German' => ['editor', 'de', [
        'title' => 'Artikel',
        'labels' => ['summary' => 'Zusammenfassung', 'seo' => 'Plugin-Beschriftung'],
    ]],
]);
