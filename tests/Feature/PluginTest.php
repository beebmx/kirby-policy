<?php

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Page;
use Kirby\Exception\NotFoundException;
use Kirby\Toolkit\I18n;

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

it('uses the blueprints of Kirby replaced by a policy file without a logged in user', function () {
    $kirby = AppWithPolicies();

    expect($kirby->site()->blueprint()->title())->toBe('Site')
        ->and($kirby->site()->blueprint()->fields())->not->toHaveKey('secret')
        ->and(Page::factory(['slug' => 'test', 'template' => 'none'])->blueprint()->title())->toBe('Page');
});

it('loads the Panel areas without a logged in user', function () {
    $area = AppWithPolicies()->load()->area('site');

    expect($area)->toBeArray()->toHaveKey('label', 'Site');
});

it('applies the policies of the site blueprint', function (string $role) {
    $blueprint = AppWithPolicies("{$role}@example.com")->site()->blueprint();

    expect($blueprint->title())->toBe('Policy site')
        ->and($blueprint->fields())->toHaveKey('text')
        ->and(isset($blueprint->fields()['secret']))->toBe($role === 'admin');
})->with(['admin', 'editor']);
