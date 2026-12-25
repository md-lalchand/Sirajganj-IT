<?php

namespace Sirajganj\CmsAddons\Services;

use Illuminate\Support\Facades\DB;

class CmsAddonSettings
{
    private ?array $settings = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function enabled(string $module): bool
    {
        $setting = $this->get('module_'.$module);

        return $setting === null
            ? (bool) config("cms-addons.modules.{$module}.enabled", false)
            : (string) $setting === '1';
    }

    public function update(array $settings): void
    {
        $now = now();
        $values = [];

        foreach ($settings as $key => $value) {
            $values[] = [
                'key' => $key,
                'value' => is_bool($value) ? (int) $value : $value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('cms_addon_settings')->upsert($values, ['key'], ['value', 'updated_at']);
        $this->settings = null;
    }

    private function all(): array
    {
        return $this->settings ??= DB::table('cms_addon_settings')->pluck('value', 'key')->all();
    }
}
