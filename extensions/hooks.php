<?php

use Beebmx\KirbyPolicy\Blueprints;
use Beebmx\KirbyPolicy\Guard;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Cms\User;

return [
    'system.loadPlugins:after' => function () {
        $this->extend([
            'blueprints' => Blueprints::lazy($this),
        ]);
    },

    'page.create:before' => function (Page $page) {
        Guard::blueprint($page->intendedTemplate()->name());
        Guard::create($page);
    },

    'page.changeTemplate:before' => function (string $template) {
        Guard::blueprint($template);
    },

    'file.create:before' => function (File $file) {
        Guard::blueprint($file->template());
        Guard::create($file);
    },

    'file.changeTemplate:before' => function (?string $template = null) {
        Guard::blueprint($template);
    },

    'user.create:before' => function (User $user) {
        Guard::blueprint($user->role()->name());
        Guard::create($user);
    },

    'user.changeRole:before' => function (string $role) {
        Guard::blueprint($role);
    },

    'page.update:before' => function (Page $page, array $strings = [], ?string $languageCode = null) {
        Guard::update($page, $strings, $languageCode);
    },

    'site.update:before' => function (Site $site, array $strings = [], ?string $languageCode = null) {
        Guard::update($site, $strings, $languageCode);
    },

    'file.update:before' => function (File $file, array $strings = [], ?string $languageCode = null) {
        Guard::update($file, $strings, $languageCode);
    },

    'user.update:before' => function (User $user, array $strings = [], ?string $languageCode = null) {
        Guard::update($user, $strings, $languageCode);
    },
];
