<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Entity;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Reads header / hero / footer / theme / contact settings of an entity, merged over global defaults.
 */
class EntitySettings
{
    private const CACHE_PREFIX = 'entity-settings:';

    private const VERSION_KEY = 'entity-settings:version';

    /** @var array<string, mixed> */
    private array $values;

    public function __construct(public readonly Entity $entity)
    {
        $version = self::version();

        $this->values = Cache::rememberForever(
            self::CACHE_PREFIX.$version.':'.$entity->id,
            fn (): array => self::load($entity),
        );
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->values, $key, $default);
    }

    /** A short public text (SiteTexts), edited in the admin; empty means the default wording. */
    public function text(string $key): string
    {
        $value = $this->get('texts.'.$key);

        return is_string($value) && trim($value) !== '' ? $value : SiteTexts::default($key);
    }

    /** @return array<int, mixed> */
    public function list(string $key): array
    {
        $value = $this->get($key, []);

        return is_array($value) ? array_values($value) : [];
    }

    /**
     * Theme tokens as CSS custom properties. Only safe values reach the stylesheet.
     *
     * @return array<string, string>
     */
    public function themeTokens(): array
    {
        $tokens = [];

        foreach ((array) $this->get('theme', []) as $name => $value) {
            if (! is_string($value) || ! preg_match('/^[a-z0-9-]{1,40}$/', (string) $name)) {
                continue;
            }

            if (ThemeValue::isSafe($value)) {
                $tokens['--ilm-'.$name] = $value;
            }
        }

        return $tokens;
    }

    /** Bumped on every settings change, so every cached read is renewed. */
    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
    }

    /**
     * The entity's contacts, each empty field taken from the group's.
     *
     * @param  array<array-key, mixed>  $own
     * @param  array<array-key, mixed>  $group
     * @return array<array-key, mixed>
     */
    private static function fillBlanks(array $own, array $group): array
    {
        foreach ($group as $key => $fallback) {
            $value = $own[$key] ?? null;
            if (is_array($value) && is_array($fallback) && ! array_is_list($value)) {
                $own[$key] = self::fillBlanks($value, $fallback);
            } elseif ($value === null || $value === '' || $value === []) {
                $own[$key] = $fallback;
            }
        }

        return $own;
    }

    /** @return array<string, mixed> */
    private static function load(Entity $entity): array
    {
        $values = [];

        $rows = AppSetting::query()
            ->whereNull('entity_id')
            ->orWhere('entity_id', $entity->id)
            ->orderByRaw('entity_id is null desc') // globals first, entity overrides
            ->get(['key', 'value']);

        foreach ($rows as $row) {
            $value = $row->key === 'contacts' && is_array($row->value) && is_array($values['contacts'] ?? null)
                ? self::fillBlanks($row->value, $values['contacts'])
                : $row->value;
            Arr::set($values, $row->key, $value);
        }

        return $values;
    }
}
