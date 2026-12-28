<?php

namespace App\Services;

use App\Models\Games;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GameSearchService {

    /**
     * Finds games whose name contains every word of the search, in any order.
     * Punctuation, accents and upper/lower case are ignored. Best matches first.
     */
    public function search(string $search): Collection {

        # "Bio-Gun" can be typed as "bio gun" or as "biogun", so both forms are compared.
        $words = [];
        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $spaced = $this->punctuationToSpaces($word);
            if ($spaced !== '') {
                $words[] = ['spaced' => $spaced, 'joined' => $this->withoutPunctuation($word)];
            }
        }

        if ($words === []) {
            return collect();
        }

        $phraseSpaced = $this->punctuationToSpaces($search);
        $phraseJoined = $this->withoutPunctuation($search);

        return Games::select('id','name','slug')
            ->get()
            ->map(function ($game) use ($words, $phraseSpaced, $phraseJoined) {

                # The leading space makes " word" match only at the start of a word.
                $spaced = ' ' . $this->punctuationToSpaces($game->name);
                $joined = ' ' . $this->withoutPunctuation($game->name);

                $allAtWordStart = true;
                foreach ($words as $word) {
                    if (!str_contains($spaced, $word['spaced']) && !str_contains($joined, $word['joined'])) {
                        return null;
                    }
                    if (!str_contains($spaced, ' ' . $word['spaced']) && !str_contains($joined, ' ' . $word['joined'])) {
                        $allAtWordStart = false;
                    }
                }

                $nameStartsWithSearch = str_starts_with($spaced, ' ' . $phraseSpaced)
                    || str_starts_with($joined, ' ' . $phraseJoined);

                return [
                    'rank' => $nameStartsWithSearch ? 0 : ($allAtWordStart ? 1 : 2),
                    'sortName' => $spaced,
                    'game' => $game,
                ];
            })
            ->filter()
            ->sort(fn ($a, $b) => [$a['rank'], $a['sortName']] <=> [$b['rank'], $b['sortName']])
            ->pluck('game')
            ->values();
    }

    # "Alwa's Bio-Gun" becomes "alwas bio gun"
    private function punctuationToSpaces(string $text): string {
        $text = preg_replace("/['`]/", '', $this->simplify($text));
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $text));
    }

    # "Alwa's Bio-Gun" becomes "alwas biogun"
    private function withoutPunctuation(string $text): string {
        $text = preg_replace('/[^a-z0-9\s]+/', '', $this->simplify($text));
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private function simplify(string $text): string {
        return strtolower(Str::ascii($text));
    }
}
