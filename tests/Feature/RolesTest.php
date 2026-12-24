<?php

use Beebmx\KirbyPolicy\Blueprints;
use Kirby\Cms\User;

// The app goes first: without one, a new user makes Kirby create its own, with its error handlers
it('wont return any blueprint for invalid role', function ($role) {
    $kirby = App();

    expect(Blueprints::for(new User(['role' => $role]), $kirby))
        ->toBeArray()
        ->toHaveCount(0);
})->with([
    ['role' => null],
    ['role' => 'invalid'],
    ['role' => 'guest'],
    ['role' => 'default'],
]);

it('return an array with blueprints for given user', function ($role) {
    $kirby = App();

    expect(Blueprints::for(new User(['role' => $role]), $kirby))
        ->toBeArray()
        ->toHaveCount(4);
})->with([
    ['role' => 'admin'],
    ['role' => 'editor'],
]);
