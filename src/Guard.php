<?php

namespace Beebmx\KirbyPolicy;

use Kirby\Cms\ModelWithContent;
use Kirby\Data\Txt;
use Kirby\Exception\NotFoundException;
use Kirby\Exception\PermissionException;
use Kirby\Toolkit\Str;

class Guard
{
    public static function blueprint(?string $name): void
    {
        $suffix = kirby()->option('beebmx.policy.suffix', 'policy');

        if (Str::endsWith($name ?? '', ".{$suffix}")) {
            throw new PermissionException("The \"{$name}\" blueprint is a policy file and cannot be used directly");
        }
    }

    public static function create(ModelWithContent $model): void
    {
        $hidden = static::names(static::hidden($model));

        foreach ($model->content()->toArray() as $key => $value) {
            $field = $hidden[static::name($key)] ?? null;

            if ($field !== null && $model->content()->get($key)->isNotEmpty()) {
                static::deny($field);
            }
        }
    }

    public static function update(ModelWithContent $model, array $strings, ?string $languageCode = null): void
    {
        $hidden = static::names(static::hidden($model));

        if (empty($hidden)) {
            return;
        }

        $current = [];

        foreach ($model->content($languageCode)->toArray() as $key => $value) {
            $current[static::name($key)] = $value;
        }

        foreach ($strings as $key => $value) {
            $name = static::name($key);

            if (isset($hidden[$name]) && (is_array($value) || (string) $value !== (string) ($current[$name] ?? ''))) {
                static::deny($hidden[$name]);
            }
        }
    }

    public static function hidden(ModelWithContent $model): array
    {
        $kirby = $model->kirby();

        if ($kirby->user()?->isKirby()) {
            return [];
        }

        $blueprint = $model->blueprint();

        try {
            $complete = Blueprints::complete($kirby, $blueprint::class, fn () => new ($blueprint::class)([
                ...$blueprint::load($blueprint->name()),
                'model' => $model,
            ])->fields());
        } catch (NotFoundException) {
            // Blueprints without a file (e.g. the default one of the users)
            return [];
        }

        return array_diff(array_keys($complete), array_keys($blueprint->fields()));
    }

    protected static function deny(string $field): never
    {
        throw new PermissionException("You are not allowed to change the \"{$field}\" field");
    }

    protected static function names(array $fields): array
    {
        return array_combine(array_map(static::name(...), $fields), $fields);
    }

    protected static function name(string|int $field): string
    {
        return (string) array_key_first(Txt::decode(Txt::encode([$field => '-'])));
    }
}
