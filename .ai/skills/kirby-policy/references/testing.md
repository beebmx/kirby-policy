# Testing policies

Create one Kirby app per role, with the blueprints of the project, and compare the fields. The example uses [Pest](https://pestphp.com), but only the Kirby part matters:

```php
<?php
// tests/Feature/PolicyTest.php

use Kirby\Cms\App;
use Kirby\Cms\Blueprint;

function appAs(string $role): App
{
    // Kirby 4 and 5 share the loaded blueprints between apps. Kirby 6 resets them
    if (! method_exists('Kirby\\Blueprint\\Blueprint', 'reset')) {
        Blueprint::$loaded = [];
    }

    return new App([
        'roots' => [
            'index' => dirname(__DIR__, 2),                       // The project
            'content' => $temp = sys_get_temp_dir().'/policy-tests',  // Never the real content
            'accounts' => $temp.'/accounts',
            'sessions' => $temp.'/sessions',
        ],
        'site' => [
            'children' => [
                ['slug' => 'test', 'template' => 'article'],
            ],
        ],
        'users' => [
            ['email' => "{$role}@example.com", 'role' => $role],
        ],
        'user' => "{$role}@example.com",
    ]);
}

it('shows each role its fields', function (string $role, array $expected) {
    $fields = appAs($role)->page('test')->blueprint()->fields();

    expect(array_keys($fields))->toBe($expected);
})->with([
    ['admin', ['text', 'notes', 'sponsor', 'tracking']],
    ['editor', ['text', 'notes']],
    ['author', ['text']],
]);

it('protects the hidden fields', function () {
    appAs('editor')->page('test')->update(['sponsor' => 'Changed']);
})->throws(Kirby\Exception\PermissionException::class, 'You are not allowed to change the "sponsor" field');
```

- Change the roots if the project has a public folder or a different structure. The app must load the real `blueprints` and `plugins`, or the policies aren't applied.
- The roles must exist in `blueprints/users`. Kirby only provides `admin` by itself.
- Test the exact list of fields, and not only that one is missing. A misspelled role hides the field from everyone.
- In Kirby 6, `fields()` also has the `pagelist` and `filelist` fields, and the ones that Kirby creates from legacy sections. Use `toHaveKey()` and `not->toHaveKey()` there if you don't want to depend on them.
- Include a role that isn't in any policy, and check the protection of every restricted field.
- Kirby versions before 4.9.8 stop running hooks in the later apps of a process once a hook throws. Run that test last, or alone.
