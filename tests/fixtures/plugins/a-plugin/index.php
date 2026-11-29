<?php

use Kirby\Cms\App;

// Loaded before kirby-policy (alphabetically), like any plugin
// that registers its own permissions and translations
App::plugin('tests/plugin', [
    'permissions' => ['access' => true],
    'translations' => [
        'en' => ['tests.plugin.label' => 'Plugin label'],
        'de' => ['tests.plugin.label' => 'Plugin-Beschriftung'],
    ],
]);
