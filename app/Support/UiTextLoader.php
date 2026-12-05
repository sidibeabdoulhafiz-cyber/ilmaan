<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Reads the interface texts from the language files, then applies the wording edited in the admin
 * (global setting "ui_texts": [group => [key => text]]). An empty override means the file's text.
 */
class UiTextLoader implements Loader
{
    public const SETTING_KEY = 'ui_texts';

    /** Language groups the admin may reword. */
    public const GROUPS = ['auth_ui', 'auth', 'passwords', 'client', 'emails', 'errors'];

    public function __construct(private readonly Loader $files) {}

    /** @return array<string, mixed> */
    public function load($locale, $group, $namespace = null): array
    {
        $lines = $this->files->load($locale, $group, $namespace);

        if (($namespace !== null && $namespace !== '*') || ! in_array($group, self::GROUPS, true)) {
            return $lines;
        }

        foreach (self::overrides()[$group] ?? [] as $key => $text) {
            if (is_string($text) && trim($text) !== '' && is_string($lines[$key] ?? null)) {
                $lines[$key] = $text;
            }
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->files->addJsonPath($path);
    }

    /** @return array<string, string> */
    public function namespaces(): array
    {
        return $this->files->namespaces();
    }

    /** @return array<string, array<string, mixed>> */
    private static function overrides(): array
    {
        try {
            return Cache::rememberForever('ui-texts:'.EntitySettings::version(), function (): array {
                $value = AppSetting::query()->whereNull('entity_id')->where('key', self::SETTING_KEY)->value('value');

                return is_array($value) ? $value : [];
            });
        } catch (Throwable) {
            return []; // Before the first migration, or while the database is down (error pages).
        }
    }
}
