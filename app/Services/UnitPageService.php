<?php

namespace App\Services;

use App\Models\Setting;

class UnitPageService
{
    public const UNIT_SLUGS = ['tkit', 'sdit', 'smpit', 'smait', 'daycare'];

    public static function isValidSlug(string $slug): bool
    {
        return in_array($slug, self::UNIT_SLUGS, true);
    }

    /**
     * Get merged unit page data (DB override on top of config/units.php defaults).
     */
    public static function get(string $slug): array
    {
        $defaults = config("units.{$slug}", []);
        if ($defaults === []) {
            abort(404);
        }

        $raw = Setting::get("unit_page_{$slug}");
        if (is_string($raw) && $raw !== '') {
            $override = json_decode($raw, true);
            if (is_array($override)) {
                return array_replace($defaults, $override);
            }
        }

        return $defaults;
    }

    /**
     * Get all units keyed by slug.
     *
     * @return array<string, array>
     */
    public static function all(): array
    {
        $result = [];
        foreach (self::UNIT_SLUGS as $slug) {
            $result[$slug] = self::get($slug);
        }

        return $result;
    }

    /**
     * Persist edited unit page data into settings table.
     */
    public static function save(string $slug, array $data): void
    {
        if (!self::isValidSlug($slug)) {
            abort(404);
        }

        Setting::updateOrCreate(
            ['key' => "unit_page_{$slug}"],
            ['value' => json_encode($data, JSON_UNESCAPED_UNICODE)]
        );
    }
}
