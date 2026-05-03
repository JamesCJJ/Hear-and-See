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
     * Search TMDB for the given title (and year, if known) and return the
     * full poster URL of the best match. Returns null if no match found,
     * the response is empty, or no result has a poster_path.
     */
    public function findPosterUrl(string $title, ?int $year = null): ?string
    {
        $title = trim($title);
        if ($title === '' || !$this->isConfigured()) {
            return null;
        }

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

        // Results are ordered by popularity. Take the first one with a poster_path.
        foreach ($results as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            $posterPath = trim((string)($candidate['poster_path'] ?? ''));
            if ($posterPath !== '') {
                return rtrim($this->imageBase, '/') . '/' . ltrim($posterPath, '/');
            }
        }

        return null;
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
