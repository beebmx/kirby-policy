<?php

use Beebmx\KirbyPolicy\Blueprints;
use Kirby\Cms\Role;
use Kirby\Toolkit\A;

beforeEach(function () {
    $this->blueprint = new Blueprints(App());
});

it('returns all the policy files', function () {
    expect($this->blueprint->files())
        ->toHaveCount(4);
});

it('loads an array with the policy', function () {
    $this->blueprint->load();

    expect(A::first($this->blueprint->files()))
        ->toBeArray();
});

it('matches the roles of a policy strictly', function () {
    $this->blueprint->withRole(new Role(['name' => 'editor']));

    expect($this->blueprint->sanitized($this->blueprint->parse([
        'text' => ['type' => 'text'],
        'truthy' => ['type' => 'text', 'policy' => [true]],
        'empty' => ['type' => 'text', 'policy' => null],
    ], 'fields')))->toBe(['text' => ['type' => 'text']]);
});

it('keeps an element named policy', function () {
    $this->blueprint->withRole(new Role(['name' => 'editor']));

    $fields = [
        'policy' => ['label' => 'Insurance policy', 'type' => 'textarea'],
        'text' => ['type' => 'text'],
    ];

    expect($this->blueprint->sanitized($this->blueprint->parse($fields, 'fields')))
        ->toBe($fields);
});

it('restricts a blueprint with a policy', function (string $role) {
    $this->blueprint->withRole(new Role(['name' => $role]));

    $blueprint = $this->blueprint->restrict([
        'title' => 'Settings',
        'policy' => 'admin',
        'options' => ['delete' => false],
        'tabs' => ['content' => ['fields' => ['text' => ['type' => 'text']]]],
    ]);

    expect($blueprint)
        ->not->toHaveKey('policy')
        ->toHaveKey('title', 'Settings')
        ->toHaveKey('options.delete', false);

    expect(isset($blueprint['tabs']))->toBe($role === 'admin');
})->with(['admin', 'editor']);

it('keeps the empty values of a blueprint', function () {
    $this->blueprint->withRole(new Role(['name' => 'editor']));

    $fields = [
        'tags' => ['type' => 'tags', 'options' => [], 'default' => null],
        'blocks' => ['type' => 'blocks', 'fieldsets' => []],
    ];

    expect($this->blueprint->sanitized($this->blueprint->parse($fields, 'fields')))
        ->toBe($fields);
});

it('removes the elements left empty by a policy', function () {
    $this->blueprint->withRole(new Role(['name' => 'editor']));

    expect($this->blueprint->sanitized($this->blueprint->parse([
        'admin' => ['columns' => ['main' => ['fields' => ['secret' => ['type' => 'text', 'policy' => 'admin']]]]],
        'content' => ['fields' => ['text' => ['type' => 'text']]],
    ], 'tabs')))->toBe(['content' => ['fields' => ['text' => ['type' => 'text']]]]);
});
