<?php

namespace Tests\Support;

use App\Models\CasePerson;
use App\Models\PoliceCase;

/**
 * Collects every English string the interface passes through __(), so tests
 * can check that each supported language has a translation for it.
 */
class TranslationKeys
{
    public static function all(): array
    {
        return array_values(array_unique(array_merge(
            self::fromSource(),
            self::dynamic(),
        )));
    }

    /** Literal keys written as __('...') in views and application code. */
    public static function fromSource(): array
    {
        $files = array_merge(
            glob(base_path('resources/views/{,*/,*/*/}*.blade.php'), GLOB_BRACE),
            glob(base_path('app/Http/{,*/}*.php'), GLOB_BRACE),
        );

        $keys = [];

        foreach ($files as $file) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $matches);

            foreach ($matches[1] as $key) {
                $keys[] = stripslashes($key);
            }
        }

        // Breadcrumb labels are listed in an @php block and translated on output.
        $breadcrumbs = file_get_contents(base_path('resources/views/partials/breadcrumbs.blade.php'));
        preg_match_all("/=>\\s*'([A-Z][^']*)'/", $breadcrumbs, $matches);
        $keys = array_merge($keys, $matches[1]);

        // Strings sent to JavaScript.
        $js = file_get_contents(base_path('resources/views/partials/js-translations.blade.php'));
        preg_match_all("/'((?:[^'\\\\]|\\\\.)+)'/", explode('];', explode('$jsStrings = [', $js)[1])[0], $matches);
        $keys = array_merge($keys, $matches[1]);

        return $keys;
    }

    /** Keys that come from data: status labels, roles, permission names. */
    public static function dynamic(): array
    {
        $badgeStatuses = ['pending', 'approved', 'rejected', 'accepted', 'returned', 'active', 'inactive'];

        return array_merge(
            array_values(PoliceCase::STATUSES),
            array_map(fn ($status) => ucwords($status), $badgeStatuses),
            array_map('ucfirst', CasePerson::ROLES),
            ['Lead', 'Investigator', 'Lead Investigator', 'Here is your current workspace overview.'],
            ['Allowed', 'Not allowed', 'Denied', config('app.name')],
            array_values(config('permissions.roles')),
            array_values(config('permissions.labels')),
            array_values(config('permissions.role_descriptions')),
        );
    }
}
