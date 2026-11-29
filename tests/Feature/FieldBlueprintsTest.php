<?php

use Beebmx\KirbyPolicy\Blueprints;
use Kirby\Cms\Role;

it('filters policies in the field based blueprint layout', function (string $role) {
    $blueprint = new Blueprints(App());
    $blueprint->withRole(new Role(['name' => $role]));

    $content = [
        'tabs' => [
            'content' => [
                'policy' => ['admin', 'editor'],
                'columns' => [
                    'main' => [
                        'fields' => [
                            'text' => ['type' => 'textarea', 'required' => false, 'minlength' => 0],
                            'admin' => ['type' => 'text', 'policy' => 'admin'],
                            'editor' => ['type' => 'text', 'policy' => 'editor'],
                            'pages' => ['type' => 'pagelist', 'policy' => 'admin'],
                            'files' => ['type' => 'filelist', 'policy' => ['admin', 'editor']],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $parsed = $blueprint->sanitized($blueprint->parse($content, 'blueprint'));
    $fields = $parsed['tabs']['content']['columns']['main']['fields'];

    expect($fields)
        ->toHaveKey($role)
        ->not->toHaveKey($role === 'admin' ? 'editor' : 'admin')
        ->toHaveKey('text.required', false)
        ->toHaveKey('text.minlength', 0)
        ->toHaveKey('files.type', 'filelist');

    expect(array_key_exists('pages', $fields))->toBe($role === 'admin');
    expect($parsed['tabs']['content'])->not->toHaveKey('policy');
    expect($fields[$role])->not->toHaveKey('policy');
})->with(['admin', 'editor']);

it('preserves YAML scalar values when filtering policies', function ($value) {
    $blueprint = new Blueprints(App());

    expect($blueprint->parse($value, 'default'))->toBe($value);
})->with([true, false, 0, 1, 1.5, 'text', null]);

it('keeps translated blueprint values for multi-language sites', function (string $role) {
    $blueprint = new Blueprints(App());
    $blueprint->withRole(new Role(['name' => $role]));

    $content = [
        'title' => ['en' => 'Page', 'de' => 'Seite'],
        'fields' => [
            'text' => [
                'label' => ['en' => 'Text', 'de' => 'Text'],
                'type' => 'text',
                'translate' => false,
            ],
            'admin' => [
                'label' => ['en' => 'Admin', 'de' => 'Verwaltung'],
                'type' => 'text',
                'policy' => 'admin',
            ],
        ],
    ];

    $parsed = $blueprint->sanitized($blueprint->parse($content, 'blueprint'));

    expect($parsed)
        ->toHaveKey('title', ['en' => 'Page', 'de' => 'Seite'])
        ->toHaveKey('fields.text.label', ['en' => 'Text', 'de' => 'Text'])
        ->toHaveKey('fields.text.translate', false);

    expect(isset($parsed['fields']['admin']))->toBe($role === 'admin');

    if ($role === 'admin') {
        expect($parsed['fields']['admin'])
            ->toHaveKey('label', ['en' => 'Admin', 'de' => 'Verwaltung'])
            ->not->toHaveKey('policy');
    }
})->with(['admin', 'editor']);
