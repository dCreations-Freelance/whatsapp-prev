<?php

namespace Database\Seeders;

use App\Services\Settings\SettingsService;
use App\Support\Settings\SettingsKeys;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(SettingsService::class);
        $existing = $service->all();

        foreach (SettingsKeys::defaults() as $group) {
            foreach ($group as $key => $default) {
                if (! $existing->has($key) && $default !== null && $default !== '') {
                    $service->put($key, $default);
                }
            }
        }
    }
}
