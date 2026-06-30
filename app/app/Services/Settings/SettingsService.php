<?php

namespace App\Services\Settings;

use App\Models\Setting;
use App\Support\Settings\SettingsKeys;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_KEY = 'settings:all';

    private const CACHE_TTL_SECONDS = 300;

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()->get($key);

        if ($value !== null) {
            return $value;
        }

        foreach (SettingsKeys::defaults() as $group) {
            if (array_key_exists($key, $group)) {
                return $group[$key];
            }
        }

        return $default;
    }

    public function put(string $key, mixed $value): void
    {
        if ($value === null || $value === '') {
            Setting::query()->where('key', $key)->delete();
        } else {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => ['v' => $value]],
            );
        }

        $this->flush();
    }

    public function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->put($key, $value);
        }
    }

    public function forget(string $key): void
    {
        $this->put($key, null);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return Collection<string, mixed>
     */
    public function all(): Collection
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return Setting::query()
                ->pluck('value', 'key')
                ->map(fn ($value) => is_array($value) ? ($value['v'] ?? $value) : $value);
        });
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function grouped(): array
    {
        $values = $this->all();

        return collect(SettingsKeys::defaults())
            ->map(function (array $group, string $groupName) use ($values) {
                $resolved = [];

                foreach ($group as $key => $default) {
                    $resolved[$key] = $values->has($key) ? $values->get($key) : $default;
                }

                return $resolved;
            })
            ->all();
    }

    public function maskedValue(string $key): string
    {
        $value = (string) $this->get($key, '');

        if ($value === '') {
            return '';
        }

        $length = strlen($value);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', max(0, $length - 4)).substr($value, -4);
    }

    public function isSensitive(string $key): bool
    {
        return in_array($key, SettingsKeys::SENSITIVE_KEYS, true);
    }
}
