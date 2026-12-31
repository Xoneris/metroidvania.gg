<?php

namespace App\Services;

use App\Models\Games;
use Illuminate\Support\Collection;

/**
 * The developer and publisher fields can hold several studios, separated by commas:
 * "Kyle Thompson, Top Hat Studios, Inc." is "Kyle Thompson" and "Top Hat Studios, Inc."
 */
class StudioNames {

    # A comma in front of one of these belongs to the company name.
    private const COMPANY_ENDINGS = 'inc|ltd|llc|co|corp|gmbh';

    /** @return string[] */
    public static function split(?string $studios): array {

        # Some imported games have \" around the names.
        $studios = str_replace(['\\', '"'], '', $studios ?? '');

        $names = preg_split('/,(?!\s*(?:' . self::COMPANY_ENDINGS . ')\.?\s*(?:,|$))/i', $studios);

        return array_values(array_filter(array_map('trim', $names), fn ($name) => $name !== ''));
    }

    /**
     * Finds the games that list every given studio as "developer" or "publisher".
     */
    public static function gamesBy(string $field, string $studios): Collection {

        $wanted = self::comparable($studios);

        if ($wanted === []) {
            return collect();
        }

        return Games::select('id','name','slug','release_date','release_window','early_access', $field)
            ->get()
            ->filter(fn ($game) => array_diff($wanted, self::comparable($game->$field)) === [])
            ->each->makeHidden($field)
            ->values();
    }

    # Ignores case and punctuation, so "Studio, Inc." and "Studio Inc" are the same studio.
    private static function comparable(?string $studios): array {
        return array_map(
            fn ($name) => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($name)) ?: $name,
            self::split($studios)
        );
    }
}
