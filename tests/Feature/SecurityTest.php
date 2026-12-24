<?php

use Beebmx\KirbyPolicy\Guard;
use Kirby\Api\Controller\Changes;
use Kirby\Cms\App as Kirby;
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

it('wont change a hidden field with another spelling of its name', function (string $key, string $field) {
    F::write($file = $this->root.'/content/note/note.txt', "Title: Note\n\n----\n\nPublished-on: Original\n\n----\n\nInternalnotes: Original\n");

    $page = AppAs($this->root, 'editor@example.com', dirname(__DIR__).'/fixtures/policies')->page('note');

    expect(fn () => $page->update([$key => 'Changed']))
        ->toThrow(PermissionException::class, "You are not allowed to change the \"{$field}\" field")
        ->and(F::read($file))->not->toContain('Changed');
})->with('spellings')->skip(
    version_compare(Kirby::version(), '4.9.8', '<'),
    'Requires Kirby 4.9.8+ to run after other tests that throw in hooks'
);

it('wont create a page with another spelling of a hidden field', function (string $key, string $field) {
    $site = AppAs($this->root, 'editor@example.com', dirname(__DIR__).'/fixtures/policies')->site();

    expect(fn () => $site->createChild(['slug' => 'new', 'template' => 'note', 'content' => ['title' => 'New', $key => 'Set']]))
        ->toThrow(PermissionException::class, "You are not allowed to change the \"{$field}\" field");
})->with('spellings')->skip(
    version_compare(Kirby::version(), '4.9.8', '<'),
    'Requires Kirby 4.9.8+ to run after other tests that throw in hooks'
);

dataset('spellings', [
    ['internalNotes', 'internalNotes'],
    ['internalnotes', 'internalNotes'],
    ['INTERNALNOTES', 'internalNotes'],
    ['published_on', 'published_on'],
    ['published-on', 'published_on'],
    ['Published On', 'published_on'],
]);

it('changes a field with an uppercase name for the roles of its policy', function () {
    F::write($file = $this->root.'/content/note/note.txt', "Title: Note\n");

    AppAs($this->root, 'admin@example.com', dirname(__DIR__).'/fixtures/policies')->page('note')->update(['internalNotes' => 'Changed']);

    expect(F::read($file))->toContain('Internalnotes: Changed');
});

it('keeps the hidden fields with uppercase names when others change', function () {
    F::write($file = $this->root.'/content/note/note.txt', "Title: Note\n\n----\n\nInternalnotes: Original\n");

    AppAs($this->root, 'editor@example.com', dirname(__DIR__).'/fixtures/policies')->page('note')->update(['text' => 'Edited']);

    expect(F::read($file))
        ->toContain('Text: Edited')
        ->toContain('Internalnotes: Original');
});

it('protects the fields hidden in another policy file', function (string $template, string $field) {
    F::write($file = $this->root."/content/test/{$template}.txt", "Title: Test\n");
    $blueprints = dirname(__DIR__).'/fixtures/policies';

    expect(fn () => AppAs($this->root, 'editor@example.com', $blueprints)->page('test')->update([$field => 'Changed']))
        ->toThrow(PermissionException::class, "You are not allowed to change the \"{$field}\" field")
        ->and(F::read($file))->not->toContain('Changed');

    AppAs($this->root, 'editor@example.com', $blueprints)->page('test')->update(['description' => 'Edited']);
    AppAs($this->root, 'admin@example.com', $blueprints)->page('test')->update([$field => 'Changed']);

    expect(F::read($file))->toContain('Description: Edited')->toContain('Changed');
})->with([
    'tab in a regular blueprint' => ['article', 'robots'],
    'tab in a policy file' => ['landing', 'robots'],
    'extended blueprint' => ['child', 'secret'],
    'policy on an element that has its own policies' => ['nested', 'robots'],
])->skip(
    version_compare(Kirby::version(), '4.9.8', '<'),
    'Requires Kirby 4.9.8+ to run after other tests that throw in hooks'
);

it('keeps the policies applied after checking the hidden fields', function () {
    F::write($this->root.'/content/test/article.txt', "Title: Test\n");
    $kirby = AppAs($this->root, 'editor@example.com', dirname(__DIR__).'/fixtures/policies');

    expect(Guard::hidden($kirby->page('test')))->toContain('robots')
        ->and($kirby->extension('blueprints', 'tabs/seo')())->not->toHaveKey('fields.robots')
        ->and($kirby->site()->createChild(['slug' => 'other', 'template' => 'article'])->blueprint()->fields())->not->toHaveKey('robots');
})->skip(
    version_compare(Kirby::version(), '4.9.8', '<'),
    'Requires Kirby 4.9.8+ to run after other tests that throw in hooks'
);

it('wont protect the fields of a policy file ignored by a regular one', function () {
    F::write($file = $this->root.'/content/test/twin.txt', "Title: Test\n");

    AppAs($this->root, 'editor@example.com', dirname(__DIR__).'/fixtures/policies')->page('test')->update(['secret' => 'Changed']);

    expect(F::read($file))->toContain('Secret: Changed');
});
