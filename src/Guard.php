<?php

namespace Beebmx\KirbyPolicy;

use Kirby\Cms\ModelWithContent;
use Kirby\Data\Data;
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
        foreach (static::hidden($model) as $field) {
            if ($model->content()->get($field)->isNotEmpty()) {
                throw new PermissionException("You are not allowed to change the \"{$field}\" field");
            }
        }
    }

    public static function update(ModelWithContent $model, array $strings, ?string $languageCode = null): void
    {
        foreach (static::hidden($model) as $field) {
            if (array_key_exists($field, $strings) && (is_array($strings[$field]) || (string) $strings[$field] !== (string) $model->content($languageCode)->get($field)->value())) {
                throw new PermissionException("You are not allowed to change the \"{$field}\" field");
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
        $file = (new Reader($kirby))->exclude($kirby->option('beebmx.policy.excluded', 'users'))->get()[$blueprint->name()] ?? null;

        if ($file === null) {
            return [];
        }

        $complete = new ($blueprint::class)([
            ...Data::read($kirby->roots()->blueprints().'/'.$file),
            'model' => $model,
            'name' => $blueprint->name(),
        ]);

        return array_diff(array_keys($complete->fields()), array_keys($blueprint->fields()));
    }
}
