<?php

namespace Beebmx\KirbyPolicy;

use ArgumentCountError;
use Kirby\Cms\App as Kirby;
use Kirby\Cms\Role;
use Kirby\Cms\User;
use Kirby\Data\Data;
use Kirby\Exception\NotFoundException;
use Kirby\Toolkit\Collection;

class Blueprints
{
    public const string DENIED = "\0policy:denied";

    protected static bool $complete = false;

    protected Collection $files;

    protected string $base;

    protected Role $role;

    public function __construct(protected Kirby $kirby, ?array $files = null)
    {
        $this->base = $this->kirby->roots()->blueprints();

        $this->files = new Collection(
            $files ?? new Reader($this->kirby)
                ->exclude(
                    $this->kirby->option('beebmx.policy.excluded', 'users')
                )->get()
        );
    }

    public function load(): static
    {
        $this->files->map(
            fn ($file) => Data::read("{$this->base}/{$file}")
        );

        return $this;
    }

    public function withRole(Role $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function files(): array
    {
        return $this->files->toArray();
    }

    public function content(): array
    {
        return $this->files
            ->map(fn ($file) => $this->restrict($file))
            ->map(fn ($file) => static::map($file,
                fn ($content, $key) => $this->parse($content, $key)
            ))->map(fn ($file) => $this->sanitized($file))->toArray();
    }

    public function restrict(array $blueprint): array
    {
        if (! $this->hasPolicy($blueprint)) {
            return $blueprint;
        }

        $allowed = $this->can($blueprint['policy']);
        unset($blueprint['policy']);

        // A denied blueprint keeps its settings (title, options, status...)
        return $allowed ? $blueprint : array_diff_key($blueprint, array_flip(['tabs', 'columns', 'sections', 'fields']));
    }

    public function parse($content, $key): mixed
    {
        return match (true) {
            is_array($content) && $this->hasPolicy($content) && ! $this->can($content['policy']) => static::DENIED,
            is_array($content) && $key !== 'policy' => static::map($content, fn ($c, $k) => $this->parse($c, $k)),
            default => $content,
        };
    }

    public function sanitized(array $content): array
    {
        foreach ($content as $key => &$value) {
            if ($value === static::DENIED) {
                unset($content[$key]);
            } elseif (is_array($value)) {
                $original = $value;
                $value = $this->sanitized($value);

                if (empty($value) && ! empty($original)) {
                    unset($content[$key]);
                }

                if ($this->hasPolicy($value)) {
                    unset($value['policy']);
                }
            }
        }

        return $content;
    }

    public function can(string|array|null $policy): bool
    {
        return $policy === $this->role->name() || is_array($policy) && in_array($this->role->name(), $policy, true);
    }

    public function hasPolicy(array $content): bool
    {
        return array_key_exists('policy', $content)
            && (is_null($content['policy']) || is_string($content['policy']) || is_array($content['policy']) && array_is_list($content['policy']));
    }

    public static function filter($array, callable $callback): array
    {
        return array_filter($array, $callback, ARRAY_FILTER_USE_BOTH);
    }

    public static function map(array $array, callable $callback): array
    {
        $keys = array_keys($array);

        try {
            $items = array_map($callback, $array, $keys);
        } catch (ArgumentCountError) {
            $items = array_map($callback, $array);
        }

        return array_combine($keys, $items);
    }

    public static function for(?User $user, ?Kirby $kirby = null): array
    {
        $app = $kirby ?? kirby();

        if (empty($user)) {
            return [];
        }

        if (! (new Profiles($app))->get()->has($user->role()->name())) {
            return [];
        }

        return (new static($app))
            ->load()
            ->withRole($user->role())
            ->content();
    }

    public static function lazy(Kirby $kirby): array
    {
        $files = static::registered($kirby);

        $replaced = $kirby->extensions('blueprints');

        return static::map($files, fn ($file, $name) => fn () => static::resolve($name, $file, $kirby, $replaced[$name] ?? null));
    }

    public static function registered(Kirby $kirby): array
    {
        $files = (new Reader($kirby))
            ->exclude($kirby->option('beebmx.policy.excluded', 'users'))
            ->get();

        return static::filter($files, fn ($file, $name) => ! str_starts_with($name, 'users/'));
    }

    public static function complete(Kirby $kirby, string $class, callable $callback): mixed
    {
        $loaded = $class::$loaded;
        $complete = static::$complete;

        $class::$loaded = array_diff_key($loaded, static::registered($kirby));
        static::$complete = true;

        try {
            return $callback();
        } finally {
            $class::$loaded = $loaded;
            static::$complete = $complete;
        }
    }

    public static function resolve(string $name, string $file, ?Kirby $kirby = null, mixed $replaced = null): array
    {
        $app = $kirby ?? kirby();

        if (static::$complete) {
            return Data::read($app->roots()->blueprints().'/'.$file);
        }

        $user = $app->user();

        if (empty($user) || ! (new Profiles($app))->get()->has($user->role()->name())) {
            // Kirby needs some blueprints without a user (e.g. "site" in the Panel login)
            if ($replaced !== null) {
                return static::replaced($replaced, $app);
            }

            throw new NotFoundException("The blueprint \"{$name}\" has no policy for the current user");
        }

        return (new static($app, [$name => $file]))
            ->load()
            ->withRole($user->role())
            ->content()[$name];
    }

    protected static function replaced(mixed $blueprint, Kirby $kirby): array
    {
        if (is_callable($blueprint)) {
            $blueprint = $blueprint($kirby);
        }

        return is_string($blueprint) ? Data::read($blueprint) : $blueprint;
    }
}
