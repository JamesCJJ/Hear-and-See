<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Core\Exception\CakeException;
use Cake\Datasource\FactoryLocator;
use Cake\Http\Client;
use Cake\ORM\Table;
use Throwable;

/**
 * Looks up poster images on TMDB (The Movie Database) by title and release
 * year and (optionally) writes the resolved URL back to the movies table.
 *
 * Used as a fallback when a chain's scraper cannot produce a usable
 * poster_url (e.g. cinema returns a bare filename and we can't guess the
 * CDN, or the source has no poster image at all).
 */
class TmdbPosterService
{
    protected const SEARCH_URL = 'https://api.themoviedb.org/3/search/movie';
    protected const DETAIL_URL = 'https://api.themoviedb.org/3/movie/';  // + {id}
    protected const DEFAULT_IMAGE_BASE = 'https://image.tmdb.org/t/p/w500';

    protected Table $movies;
    protected Client $http;
    protected string $imageBase;
    protected ?string $bearerToken;
    protected ?string $apiKey;

    public function __construct(?Client $http = null)
    {
        $this->movies = FactoryLocator::get('Table')->get('Movies');

        $config = (array)Configure::read('Tmdb');
        $this->bearerToken = trim((string)($config['bearerToken'] ?? '')) ?: null;
        $this->apiKey = trim((string)($config['apiKey'] ?? '')) ?: null;
        $this->imageBase = trim((string)($config['imageBase'] ?? '')) ?: self::DEFAULT_IMAGE_BASE;

        $this->http = $http ?? new Client([
            'timeout' => 15,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'HearAndSee/1.0 TmdbPoster',
            ],
        ]);
    }

    public function isConfigured(): bool
    {
        return $this->bearerToken !== null || $this->apiKey !== null;
    }

    /**
     * Returns true if the existing poster URL already looks like something a
     * browser can load (http(s) scheme). Bare filenames / empty strings count
     * as broken and warrant a TMDB lookup.
     */
    public function posterLooksUsable(?string $posterUrl): bool
    {
        if ($posterUrl === null) {
            return false;
        }
        $trimmed = trim($posterUrl);
        if ($trimmed === '') {
            return false;
        }
        return str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://');
    }

    /**
     * Live-broadcast / non-feature signals. Titles containing any of these
     * are not movies (they're filmed theatre, opera, ballet, festival
     * placeholders) and TMDB does not index them - we'd only get a wrong
     * fuzzy match. Skip cleanly.
     */
    protected const NON_FEATURE_SIGNALS = [
        'NT Live',
        'Met Opera',
        'La Scala',
        'Paris Opera Ballet',
        'Opera di Roma',
        'EXHIBITION ON SCREEN',
        'FILM FESTIVAL',
    ];

    public function isLiveBroadcastEvent(string $title): bool
    {
        // Collapse internal whitespace so "NT  Live" with double space still
        // matches "NT Live".
        $normalized = preg_replace('/\s+/', ' ', trim($title)) ?? $title;
        foreach (self::NON_FEATURE_SIGNALS as $signal) {
            if (stripos($normalized, $signal) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns true if the title looks like a festival-circuit entry
     * (e.g. "GER26 22 Laps", "BFF24 Some Film"). Festival entries are
     * the cluster of titles that consistently fail TMDB lookup because
     * those films don't have wide releases. The UI can branch on this
     * to show a festival-themed placeholder rather than a generic
     * missing-poster image.
     */
    public function isFestivalEntry(string $title): bool
    {
        return (bool)preg_match('/^[A-Z]{2,4}\d{2}\s+/', trim($title));
    }

    /**
     * Categorise what kind of placeholder a UI should show when a movie
     * has no usable poster. Returns one of:
     *   "poster"          - movie has a usable poster_url, no placeholder needed
     *   "live_broadcast"  - filmed theatre/opera/ballet, never has a poster
     *   "festival"        - festival-circuit entry, often won't have a poster
     *   "missing"         - everything else - poster just hasn't been resolved yet
     */
    public function placeholderKindFor(string $title, ?string $posterUrl): string
    {
        if ($this->posterLooksUsable($posterUrl)) {
            return 'poster';
        }
        if ($this->isLiveBroadcastEvent($title)) {
            return 'live_broadcast';
        }
        if ($this->isFestivalEntry($title)) {
            return 'festival';
        }
        return 'missing';
    }

    /**
     * Returns the relative path (under webroot/) of the SVG placeholder
     * to use for a movie. If the movie already has a usable poster URL,
     * pass that URL through unchanged. Otherwise pick a placeholder based
     * on the title (festival / live broadcast / generic missing).
     *
     * Templates and controllers should prefer this over hardcoding a
     * specific placeholder filename.
     */
    public function posterUrlOrPlaceholder(string $title, ?string $posterUrl): string
    {
        $kind = $this->placeholderKindFor($title, $posterUrl);
        if ($kind === 'poster') {
            return (string)$posterUrl;
        }
        return match ($kind) {
            'festival' => 'posters/placeholder-festival.svg',
            'live_broadcast' => 'posters/placeholder-live-broadcast.svg',
            default => 'posters/placeholder-missing.svg',
        };
    }

    /**
     * Build a sequence of progressively-broader (title, year) search variants
     * to try in order. The first variant that matches wins. Each variant
     * fixes a specific reason exact-search failed:
     *
     *   1. Original title + release year                   (exact)
     *   2. "(YYYY)" parsed from title -> use as the year   (re-releases of old films)
     *   3. Strip festival prefix (e.g. "GER26 ")           (German Film Festival entries)
     *   4. Strip parenthetical suffix                       (e.g. "(Encore)", "(1976)")
     *   5. Strip "Nth Anniversary" suffix without year      (anniversary screenings)
     *   6. Strip "Director's Cut / Re-release / Encore"     (alt cuts)
     *
     * Variants are deduped (same lowercased title+year never tried twice).
     *
     * @return list<array{title: string, year: ?int}>
     */
    public function buildSearchVariants(string $title, ?int $year): array
    {
        $variants = [];
        $seen = [];
        $add = function (string $t, ?int $y) use (&$variants, &$seen): void {
            $t = trim($t);
            if ($t === '') {
                return;
            }
            $key = mb_strtolower($t) . '|' . ($y ?? '');
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $variants[] = ['title' => $t, 'year' => $y];
        };

        // 1. Original
        $add($title, $year);

        // 2. "(YYYY)" suffix - use that year, strip from title
        if (preg_match('/\s*\((\d{4})\)\s*$/', $title, $m)) {
            $stripped = trim((string)preg_replace('/\s*\(\d{4}\)\s*$/', '', $title));
            $add($stripped, (int)$m[1]);
        }

        // 3. Festival prefix like "GER26 ", "BFF26 ", "FFF24 " - 2-4 caps + 2 digits + space.
        $noFest = preg_replace('/^[A-Z]{2,4}\d{2}\s+/', '', $title);
        if ($noFest !== null && $noFest !== $title) {
            $add($noFest, $year);
            $add($noFest, null);
        }

        // 4. Strip generic parenthetical suffixes like "(Encore)", "(Director's Cut)"
        $noParens = preg_replace('/\s*\([^)]*\)\s*$/', '', $title);
        if ($noParens !== null && $noParens !== $title) {
            $add($noParens, $year);
            $add($noParens, null);
        }

        // 5. Strip "Nth Anniversary" suffix (with or without leading "-" or ":").
        // Anniversaries are old films now showing, so the release_year on the
        // row is the screening year, not the film's year - search without year.
        $noAnniv = preg_replace('/\s*[-:]?\s+\d+(st|nd|rd|th)\s+Anniversary.*$/i', '', $title);
        if ($noAnniv !== null && $noAnniv !== $title) {
            $add($noAnniv, null);
        }

        // 6. Strip alt-cut markers - same reasoning as anniversaries
        $noMarkers = preg_replace(
            '/\s*[-:]?\s*(Director\'?s Cut|Re-?[Rr]elease|Encore).*$/i',
            '',
            $title
        );
        if ($noMarkers !== null && $noMarkers !== $title) {
            $add($noMarkers, null);
        }

        // 7. Final fallback: original title with no year filter. Catches
        // classic films being re-screened where release_year is the
        // current screening year, not the film's actual year. The Jaccard
        // title-compatibility check rejects fuzzy popular hits.
        if ($year !== null) {
            $add($title, null);
        }

        return $variants;
    }

    /**
     * Search TMDB for the given title and year, returning the full poster URL
     * of the best match. Tries multiple normalised variants of the title and
     * skips known live-broadcast events (NT Live / Met Opera / etc.) up front.
     */
    public function findPosterUrl(string $title, ?int $year = null): ?string
    {
        $title = trim($title);
        if ($title === '' || !$this->isConfigured()) {
            return null;
        }

        if ($this->isLiveBroadcastEvent($title)) {
            return null;
        }

        foreach ($this->buildSearchVariants($title, $year) as $variant) {
            $url = $this->searchTmdbOnce($variant['title'], $variant['year']);
            if ($url !== null) {
                return $url;
            }
        }

        return null;
    }

    protected function searchTmdbOnce(string $title, ?int $year): ?string
    {
        $query = ['query' => $title, 'include_adult' => 'false'];
        if ($year !== null && $year > 1800) {
            $query['year'] = (string)$year;
        }

        $headers = [];
        if ($this->bearerToken !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
        } else {
            $query['api_key'] = $this->apiKey;
        }

        try {
            $response = $this->http->get(self::SEARCH_URL, $query, ['headers' => $headers]);
        } catch (Throwable) {
            return null;
        }

        if (!$response->isOk()) {
            return null;
        }

        $body = $response->getJson();
        if (!is_array($body)) {
            return null;
        }

        $results = $body['results'] ?? [];
        if (!is_array($results) || $results === []) {
            return null;
        }

        // Pick the first result that (a) has a poster, and (b) whose title
        // is similar enough to the search title to not be a wildly wrong
        // fuzzy hit. TMDB returns popular results first, which can pick
        // up unrelated films when the search term is a fragment of a
        // longer popular title (e.g. "Prosecution" -> "Witness for the
        // Prosecution"). We require Jaccard token overlap of >= 0.5.
        foreach ($results as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            $posterPath = trim((string)($candidate['poster_path'] ?? ''));
            if ($posterPath === '') {
                continue;
            }
            $tmdbTitle = (string)($candidate['title'] ?? '');
            if (!$this->titlesAreCompatible($title, $tmdbTitle)) {
                continue;
            }
            return rtrim($this->imageBase, '/') . '/' . ltrim($posterPath, '/');
        }

        return null;
    }

    /**
     * Returns true if the two titles look like they refer to the same film,
     * using normalised-token Jaccard similarity. Used to reject false-positive
     * TMDB matches where the search term is a fragment of a more popular
     * unrelated title.
     *
     * Threshold of 0.5 was chosen so that:
     *   - "Berlin Hero" vs "Race"           -> 0.0 reject
     *   - "Prosecution" vs "Witness for the Prosecution" -> 0.25 reject
     *   - "Top Gun Maverick" vs "Top Gun Maverick" -> 1.0 accept
     *   - "Top Gun" vs "Top Gun Maverick"   -> 0.67 accept (legit prefix)
     */
    protected function titlesAreCompatible(string $a, string $b): bool
    {
        $tokensA = $this->tokenizeForCompare($a);
        $tokensB = $this->tokenizeForCompare($b);
        if ($tokensA === [] || $tokensB === []) {
            return false;
        }

        $intersect = array_intersect($tokensA, $tokensB);
        $union = array_unique(array_merge($tokensA, $tokensB));
        if ($union === []) {
            return false;
        }
        $jaccard = count($intersect) / count($union);
        return $jaccard >= 0.5;
    }

    /**
     * @return list<string>
     */
    protected function tokenizeForCompare(string $title): array
    {
        // Strip diacritics so "Sirāt" tokenizes the same as "Sirat" and
        // "Málaga" the same as "Malaga". iconv with TRANSLIT//IGNORE
        // gracefully drops anything it can't represent in ASCII.
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
        if ($ascii === false) {
            $ascii = $title;
        }

        // Also strip the same release-context markers we strip when
        // building search variants, so a title like "Das Boot - Director's
        // Cut" tokenises identically to "Das Boot" - otherwise the
        // extra "director / s / cut" tokens drag Jaccard below threshold
        // and we reject what is actually the right film.
        $ascii = (string)preg_replace('/^[A-Z]{2,4}\d{2}\s+/i', '', $ascii);
        $ascii = (string)preg_replace(
            '/\s*[-:]?\s*(Director\'?s Cut|Re-?[Rr]elease|Encore).*$/i',
            '',
            $ascii
        );
        $ascii = (string)preg_replace(
            '/\s*[-:]?\s+\d+(st|nd|rd|th)\s+Anniversary.*$/i',
            '',
            $ascii
        );

        $normalized = strtolower($ascii);
        $normalized = preg_replace('/[^a-z0-9]+/', ' ', $normalized) ?? '';
        return array_values(array_filter(explode(' ', $normalized), fn(string $t) => $t !== ''));
    }

    /**
     * Search TMDB for the given title + year and pull the full metadata
     * envelope (search + detail with credits + release_dates) for the
     * best match. Returns null when no compatible result is found.
     *
     * Shape:
     *   [
     *     'tmdb_id'    => int,
     *     'title'      => string,
     *     'overview'   => string,
     *     'runtime'    => int|null,        // minutes
     *     'poster_url' => string|null,     // full CDN URL
     *     'genres'     => list<string>,
     *     'director'   => string,          // comma-joined if multiple
     *     'cast'       => string,          // top-5 names, comma-joined
     *     'rating'     => string,          // AU-normalised, may be ''
     *     'release_date' => string|null,   // 'Y-m-d'
     *   ]
     *
     * @return array<string,mixed>|null
     */
    public function findMetadata(string $title, ?int $year = null): ?array
    {
        $title = trim($title);
        if ($title === '' || !$this->isConfigured()) {
            return null;
        }
        if ($this->isLiveBroadcastEvent($title)) {
            return null;
        }

        foreach ($this->buildSearchVariants($title, $year) as $variant) {
            $hit = $this->searchTmdbForHit($variant['title'], $variant['year']);
            if ($hit === null) {
                continue;
            }
            $detail = $this->fetchTmdbDetail((int)$hit['id']);
            if ($detail === null) {
                continue;
            }
            return $this->packageMetadata($detail);
        }
        return null;
    }

    /** Like searchTmdbOnce but returns the full hit envelope, not just a poster URL. */
    protected function searchTmdbForHit(string $title, ?int $year): ?array
    {
        $query = ['query' => $title, 'include_adult' => 'false'];
        if ($year !== null && $year > 1800) {
            $query['year'] = (string)$year;
        }
        $headers = [];
        if ($this->bearerToken !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
        } else {
            $query['api_key'] = $this->apiKey;
        }

        try {
            $response = $this->http->get(self::SEARCH_URL, $query, ['headers' => $headers]);
        } catch (Throwable) {
            return null;
        }
        if (!$response->isOk()) {
            return null;
        }
        $body = $response->getJson();
        if (!is_array($body)) {
            return null;
        }

        foreach (($body['results'] ?? []) as $candidate) {
            if (!is_array($candidate) || empty($candidate['id'])) {
                continue;
            }
            $tmdbTitle = (string)($candidate['title'] ?? '');
            if (!$this->titlesAreCompatible($title, $tmdbTitle)) {
                continue;
            }
            return $candidate;
        }
        return null;
    }

    /** GET /movie/{id}?append_to_response=credits,release_dates */
    protected function fetchTmdbDetail(int $tmdbId): ?array
    {
        $url   = self::DETAIL_URL . $tmdbId;
        $query = ['append_to_response' => 'credits,release_dates'];

        $headers = [];
        if ($this->bearerToken !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
        } else {
            $query['api_key'] = $this->apiKey;
        }

        try {
            $response = $this->http->get($url, $query, ['headers' => $headers]);
        } catch (Throwable) {
            return null;
        }
        if (!$response->isOk()) {
            return null;
        }
        $body = $response->getJson();
        return is_array($body) ? $body : null;
    }

    /** Boil a TMDB detail envelope down to our flat metadata shape. */
    protected function packageMetadata(array $detail): array
    {
        $posterPath = trim((string)($detail['poster_path'] ?? ''));
        $posterUrl  = $posterPath !== ''
            ? rtrim($this->imageBase, '/') . '/' . ltrim($posterPath, '/')
            : null;

        $genres = [];
        foreach ($detail['genres'] ?? [] as $g) {
            if (is_array($g) && !empty($g['name'])) $genres[] = (string)$g['name'];
        }

        // Director(s) from credits.crew; cast from credits.cast.
        $directors = [];
        $cast      = [];
        $credits   = $detail['credits'] ?? [];
        foreach (($credits['crew'] ?? []) as $person) {
            if (is_array($person) && ($person['job'] ?? '') === 'Director' && !empty($person['name'])) {
                $directors[] = (string)$person['name'];
            }
        }
        foreach (($credits['cast'] ?? []) as $person) {
            if (is_array($person) && !empty($person['name']) && count($cast) < 5) {
                $cast[] = (string)$person['name'];
            }
        }

        // Australian rating: walk release_dates.results for country AU and
        // pick the first non-empty certification. Fall back to the US cert
        // (PG-13/R/etc) which normaliseAuRating maps onto the AU set.
        $rawRating = '';
        foreach (($detail['release_dates']['results'] ?? []) as $countryBlock) {
            if (!is_array($countryBlock) || ($countryBlock['iso_3166_1'] ?? '') !== 'AU') continue;
            foreach (($countryBlock['release_dates'] ?? []) as $rd) {
                if (is_array($rd) && !empty($rd['certification'])) {
                    $rawRating = (string)$rd['certification'];
                    break 2;
                }
            }
        }
        if ($rawRating === '') {
            foreach (($detail['release_dates']['results'] ?? []) as $countryBlock) {
                if (!is_array($countryBlock) || ($countryBlock['iso_3166_1'] ?? '') !== 'US') continue;
                foreach (($countryBlock['release_dates'] ?? []) as $rd) {
                    if (is_array($rd) && !empty($rd['certification'])) {
                        $rawRating = (string)$rd['certification'];
                        break 2;
                    }
                }
            }
        }

        return [
            'tmdb_id'      => (int)($detail['id'] ?? 0),
            'title'        => (string)($detail['title'] ?? ''),
            'overview'     => (string)($detail['overview'] ?? ''),
            'runtime'      => isset($detail['runtime']) && (int)$detail['runtime'] > 0 ? (int)$detail['runtime'] : null,
            'poster_url'   => $posterUrl,
            'genres'       => $genres,
            'director'     => implode(', ', $directors),
            'cast'         => implode(', ', $cast),
            'rating'       => self::normaliseAuRating($rawRating),
            'release_date' => isset($detail['release_date']) && $detail['release_date'] !== '' ? (string)$detail['release_date'] : null,
        ];
    }

    /**
     * Map whatever TMDB hands us into the Australian classification set
     * Sharon's filter UI knows about: G, PG, M, MA15+, R18+, CTC, E.
     *
     * TMDB sometimes returns AU certs with internal spaces ("MA 15+",
     * "R 18+") or falls back to US codes when there's no AU release on
     * file. PG-13 collapses to M (closest AU equivalent). NR/UR/empty
     * become CTC ("check the classification"), our catch-all unrated
     * bucket.
     */
    public static function normaliseAuRating(string $raw): string
    {
        $r = strtoupper(trim($raw));
        if ($r === '') return '';

        // Drop internal whitespace ("MA 15+" → "MA15+").
        $r = preg_replace('/\s+/', '', $r) ?? $r;

        return match ($r) {
            'G', 'PG', 'M', 'MA15+', 'R18+', 'CTC', 'E', 'X18+' => $r,
            'PG13', 'PG-13'                                     => 'M',
            'R', 'NC17', 'NC-17'                                => 'R18+',
            'NR', 'UR', 'UNRATED'                               => 'CTC',
            default                                             => 'CTC',
        };
    }

    /**
     * Resolve and persist a TMDB poster for the given movie row. Returns
     * the poster URL (existing or newly resolved) or null if no match was
     * found. If the existing poster_url is already usable, it is returned
     * as-is and TMDB is not contacted.
     *
     * @param object $movie The movie entity (must have id, title, release_year, poster_url)
     */
    public function resolveAndPersist(object $movie): ?string
    {
        $existing = (string)($movie->poster_url ?? '');
        if ($this->posterLooksUsable($existing)) {
            return $existing;
        }

        $year = isset($movie->release_year) && $movie->release_year !== null
            ? (int)$movie->release_year
            : null;
        $title = (string)($movie->title ?? '');

        $posterUrl = $this->findPosterUrl($title, $year);
        if ($posterUrl === null) {
            return null;
        }

        try {
            $movie->poster_url = $posterUrl;
            $this->movies->saveOrFail($movie);
        } catch (Throwable $e) {
            throw new CakeException(sprintf(
                'Failed to persist TMDB poster for movie #%s: %s',
                (string)($movie->id ?? '?'),
                $e->getMessage()
            ));
        }

        return $posterUrl;
    }
}
