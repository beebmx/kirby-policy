<?php

use Beebmx\KirbyPolicy\Guard;
use Kirby\Api\Controller\Changes;
use Kirby\Cms\App as Kirby;
use Kirby\Cms\Blueprint;
use Kirby\Exception\PermissionException;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/kirby-policy-'.uniqid();

    Dir::copy(dirname(__DIR__).'/fixtures/accounts', $this->root.'/accounts');
    F::write($this->root.'/content/secret/admin.txt', "Title: Secret\n\n----\n\nText: Public\n\n----\n\nPrivate: Original\n");
});

afterEach(function () {
    Dir::remove($this->root);
});

function AppAs(string $root, string $user): Kirby
{
    Kirby::$enableWhoops = false;

    if (! method_exists('Kirby\\Blueprint\\Blueprint', 'reset')) {
        Blueprint::$loaded = [];
    }

    $kirby = new Kirby([
        'roots' => [
            'index' => $root,
            'base' => $base = dirname(__DIR__, 2),
            'content' => $root.'/content',
            'accounts' => $root.'/accounts',
            'sessions' => $root.'/sessions',
            'blueprints' => $base.'/tests/blueprints',
            'roles' => $base.'/tests/blueprints/users',
            'plugins' => $base.'/tests/fixtures/plugins',
        ],
    ]);

    $kirby->impersonate($user);

    return $kirby;
}

it('resolves the policy blueprints for the current user', function () {
    $kirby = AppAs($this->root, 'editor@example.com');
    $blueprint = $kirby->extension('blueprints', 'pages/admin');

    expect($blueprint())->not->toHaveKey('columns.main.sections.fields.fields.private');

    $kirby->impersonate('admin@example.com');

    expect($blueprint())->toHaveKey('columns.main.sections.fields.fields.private');
});

it('wont change a field hidden by a policy', function () {
    $page = AppAs($this->root, 'editor@example.com')->page('secret');

    expect(fn () => $page->update(['private' => 'Changed']))
        ->toThrow(PermissionException::class, 'You are not allowed to change the "private" field')
        ->and(F::read($this->root.'/content/secret/admin.txt'))->toContain('Private: Original');
});

it('changes the visible fields with the hidden values unchanged', function () {
    AppAs($this->root, 'editor@example.com')->page('secret')->update(['text' => 'Edited', 'private' => 'Original']);

    expect(F::read($this->root.'/content/secret/admin.txt'))
        ->toContain('Text: Edited')
        ->toContain('Private: Original');
});

it('changes a field for the roles of its policy', function () {
    AppAs($this->root, 'admin@example.com')->page('secret')->update(['private' => 'Changed']);

    expect(F::read($this->root.'/content/secret/admin.txt'))->toContain('Private: Changed');
});

it('publishes changes with the hidden fields unchanged', function () {
    $page = AppAs($this->root, 'editor@example.com')->page('secret');

    Changes::publish($page, ['text' => 'Published']);

    expect(F::read($this->root.'/content/secret/admin.txt'))
        ->toContain('Text: Published')
        ->toContain('Private: Original');
})->skip(! class_exists('Kirby\\Api\\Controller\\Changes'), 'Content versions require Kirby 5+');

it('wont use a policy file as blueprint', function (?string $name, bool $denied) {
    AppAs($this->root, 'kirby');

    $denied
        ? expect(fn () => Guard::blueprint($name))->toThrow(PermissionException::class)
        : expect(fn () => Guard::blueprint($name))->not->toThrow(PermissionException::class);
})->with([
    ['admin.policy', true],
    ['demo.policy', true],
    ['admin', false],
    ['privacy-policy', false],
    [null, false],
]);

it('wont create a page with a field hidden by a policy', function () {
    $kirby = AppAs($this->root, 'editor@example.com');

    expect(fn () => $kirby->site()->createChild(['slug' => 'new', 'template' => 'admin', 'content' => ['title' => 'New', 'private' => 'Set']]))
        ->toThrow(PermissionException::class, 'You are not allowed to change the "private" field');
})->skip(
    // Kirby < 4.9.8 stops running hooks in later apps of the same process once a hook throws
    version_compare(Kirby::version(), '4.9.8', '<'),
    'Requires Kirby 4.9.8+ to run after other tests that throw in hooks'
);

it('creates a page with the fields of its role', function (string $user) {
    $page = AppAs($this->root, $user)->site()->createChild([
        'slug' => 'new',
        'template' => 'admin',
        'content' => $user === 'admin@example.com' ? ['title' => 'New', 'private' => 'Set'] : ['title' => 'New', 'text' => 'Text'],
    ]);

    expect($page->exists())->toBeTrue();
})->with(['admin@example.com', 'editor@example.com']);

it('changes every field for the kirby super user', function () {
    F::write($this->root.'/content/note/editor.txt', "Title: Note\n\n----\n\nPrivate: Original\n");

    AppAs($this->root, 'kirby')->page('note')->update(['private' => 'Changed']);

    expect(F::read($this->root.'/content/note/editor.txt'))->toContain('Private: Changed');
});
