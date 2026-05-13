<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Datasource\FactoryLocator;

/**
 * Small helper for account-level preferences.
 *
 * The values are stored in user_preferences so they can follow a user across
 * browsers/devices. The front end still mirrors them into localStorage for
 * instant UI feedback and guest users.
 */
class UserPreferenceService
{
    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'view_preference' => 'full',
            'high_contrast' => false,
            'open_captions' => true,
            'subtitles' => true,
            'cinema_hoyts' => true,
            'cinema_village' => false,
            'cinema_palace' => false,
            'weekly_digest' => false,
            'new_releases' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function read(int $userId): array
    {
        $defaults = self::defaults();

        if ($userId <= 0) {
            return $defaults;
        }

        try {
            $table = FactoryLocator::get('Table')->get('UserPreferences');
            $row = $table->find()
                ->where(['user_id' => $userId])
                ->first();

            if (!$row) {
                return $defaults;
            }

            $prefs = $defaults;
            $prefs['view_preference'] = self::normaliseViewPreference((string)($row->view_preference ?? 'full'));
            $prefs['high_contrast'] = (bool)($row->high_contrast ?? false);
            $prefs['open_captions'] = (bool)($row->alert_open_captions ?? true);
            $prefs['subtitles'] = (bool)($row->alert_subtitles ?? true);
            $prefs['cinema_hoyts'] = (bool)($row->alert_cinema_hoyts ?? true);
            $prefs['cinema_village'] = (bool)($row->alert_cinema_village ?? false);
            $prefs['cinema_palace'] = (bool)($row->alert_cinema_palace ?? false);
            $prefs['weekly_digest'] = (bool)($row->alert_weekly_digest ?? false);
            $prefs['new_releases'] = (bool)($row->alert_new_releases ?? false);

            return $prefs;
        } catch (\Throwable) {
            return $defaults;
        }
    }

    /**
     * @param array<string, mixed> $patch
     */
    public static function save(int $userId, array $patch): bool
    {
        if ($userId <= 0) {
            return false;
        }

        try {
            $table = FactoryLocator::get('Table')->get('UserPreferences');
            $row = $table->find()
                ->where(['user_id' => $userId])
                ->first();

            $now = date('Y-m-d H:i:s');

            if (!$row) {
                $row = $table->newEmptyEntity();
                $row->user_id = $userId;
                $row->created = $now;
            }

            // Public preference keys (used by /api/customer/preferences and
            // the toggles on /dashboard/) are un-prefixed for readability.
            // The db columns are alert_*. This map bridges the two so we
            // don't force callers to think in column names.
            $publicToColumn = [
                'view_preference' => 'view_preference',
                'high_contrast'   => 'high_contrast',
                'open_captions'   => 'alert_open_captions',
                'subtitles'       => 'alert_subtitles',
                'cinema_hoyts'    => 'alert_cinema_hoyts',
                'cinema_village'  => 'alert_cinema_village',
                'cinema_palace'   => 'alert_cinema_palace',
                'weekly_digest'   => 'alert_weekly_digest',
                'new_releases'    => 'alert_new_releases',
            ];

            foreach ($publicToColumn as $publicKey => $column) {
                if (!array_key_exists($publicKey, $patch)) {
                    continue;
                }
                if ($column === 'view_preference') {
                    $row->$column = self::normaliseViewPreference((string)$patch[$publicKey]);
                } else {
                    $row->$column = !empty($patch[$publicKey]) ? 1 : 0;
                }
            }

            $row->modified = $now;

            return (bool)$table->save($row);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function normaliseViewPreference(string $value): string
    {
        return $value === 'lite' ? 'lite' : 'full';
    }

    /**
     * @param array<string, mixed> $prefs
     * @return array<string, bool>
     */
    public static function extractAlertPreferences(array $prefs): array
    {
        $defaults = self::defaults();

        return [
            'open_captions' => (bool)($prefs['open_captions'] ?? $defaults['open_captions']),
            'subtitles' => (bool)($prefs['subtitles'] ?? $defaults['subtitles']),
            'cinema_hoyts' => (bool)($prefs['cinema_hoyts'] ?? $defaults['cinema_hoyts']),
            'cinema_village' => (bool)($prefs['cinema_village'] ?? $defaults['cinema_village']),
            'cinema_palace' => (bool)($prefs['cinema_palace'] ?? $defaults['cinema_palace']),
            'weekly_digest' => (bool)($prefs['weekly_digest'] ?? $defaults['weekly_digest']),
            'new_releases' => (bool)($prefs['new_releases'] ?? $defaults['new_releases']),
        ];
    }

    /**
     * @param array<string, bool> $prefs
     */
    public static function countActiveAlertCategories(array $prefs): int
    {
        $n = 0;
        if (!empty($prefs['open_captions']) || !empty($prefs['subtitles'])) {
            $n++;
        }
        if (!empty($prefs['cinema_hoyts']) || !empty($prefs['cinema_village']) || !empty($prefs['cinema_palace'])) {
            $n++;
        }
        if (!empty($prefs['weekly_digest'])) {
            $n++;
        }
        if (!empty($prefs['new_releases'])) {
            $n++;
        }

        return $n;
    }
}
