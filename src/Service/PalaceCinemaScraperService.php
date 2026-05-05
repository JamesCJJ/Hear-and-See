<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Exception\CakeException;
use Cake\Datasource\FactoryLocator;
use Cake\Http\Client;
use Cake\I18n\Date;
use Cake\ORM\Table;
use Cake\Utility\Text;
use Cake\Console\ConsoleIo;
use DateTimeImmutable;
use Throwable;

/**
 * Palace has no public sessions API. Sessions are embedded inside the
 * Next.js __NEXT_DATA__ <script> tag of each cinema's HTML page. The
 * "English Subtitles" caption comes from a per-movie language string
 * served by /movies/{slug}, so we make one detail call per unique movie
 * slug seen across all cinemas.
 */
class PalaceCinemaScraperService
{
    protected const MOVIE_DETAIL_URL = 'https://prod-api.palace-cinemas.workers.dev/movies/';
    protected const POSTER_BASE_URL = 'https://www.palacecinemas.com.au/gcs/production-cms-storage-bucket/';
    protected const NEXT_START_TAG = 'id="__NEXT_DATA__" type="application/json">';
    protected const NEXT_END_TAG = '</script>';

    protected Table $cinemaSources;
    protected Table $movies;
    protected Table $movieSessions;
    protected Client $http;

    public function __construct()
    {
        $locator = FactoryLocator::get('Table');
        $this->cinemaSources = $locator->get('CinemaSources');
        $this->movies = $locator->get('Movies');
        $this->movieSessions = $locator->get('MovieSessions');

        $this->http = new Client([
            'timeout' => 30,
            'headers' => [
                'Accept' => 'text/html,application/json,*/*',
                'User-Agent' => 'HearAndSee/1.0 Palace Scraper',
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function scrape(
        int $days = 14,
        int $delaySeconds = 1,
        ?int $rowLimit = null,
        ?ConsoleIo $io = null
    ): array {
        if ($days < 1) {
            throw new CakeException('Days must be at least 1.');
        }

        $query = $this->cinemaSources
            ->find()
            ->where([
                'chain' => 'Palace',
                'is_active' => true,
            ])
            ->where(function ($exp) {
                return $exp->isNotNull('cinema_sessions_url');
            })
            ->orderByAsc('id');

        if ($rowLimit !== null && $rowLimit > 0) {
            $query->limit($rowLimit);
        }

        $sources = $query->all()->toList();

        if ($sources === []) {
            throw new CakeException(
                'No active Palace cinema sources with cinema_sessions_url were found in cinema_sources.'
            );
        }

        $today = Date::today()->format('Y-m-d');
        $cutoff = Date::today()->addDays($days)->format('Y-m-d');

        $sourcesProcessed = 0;
        $requestsAttempted = 0;
        $moviesUpserted = 0;
        $sessionsSaved = 0;
        $sessionsSkipped = 0;
        $errors = 0;

        // Pass 1 — scrape cinema HTML, collect raw sessions per cinema and unique movie slugs
        $cinemaPayloads = [];
        $movieSlugs = [];

        foreach ($sources as $source) {
            $sourcesProcessed++;
            $url = (string)$source->cinema_sessions_url;
            $io?->out(sprintf('[Cinema %d] %s', (int)$source->id, (string)$source->cinema_name));
            $io?->out('  Fetching: ' . $url, 1);
            $requestsAttempted++;

            try {
                if ($delaySeconds > 0) {
                    sleep($delaySeconds);
                }
                $movies = $this->fetchCinemaSessions($url);
                $cinemaPayloads[(int)$source->id] = $movies;
                foreach ($movies as $movie) {
                    $slug = trim((string)($movie['slug'] ?? ''));
                    if ($slug !== '') {
                        $movieSlugs[$slug] = true;
                    }
                }
            } catch (Throwable $e) {
                $errors++;
                $io?->warning(sprintf(
                    '  Failed to scrape cinema source #%d: %s',
                    (int)$source->id,
                    $e->getMessage()
                ));
                $cinemaPayloads[(int)$source->id] = [];
            }
        }

        // Pass 2 — fetch movie details to derive English Subtitles flag per slug
        $hasEnglishSubs = [];
        $io?->out(sprintf('Fetching language data for %d unique movies...', count($movieSlugs)));
        foreach (array_keys($movieSlugs) as $slug) {
            $requestsAttempted++;
            try {
                if ($delaySeconds > 0) {
                    sleep($delaySeconds);
                }
                $details = $this->fetchJson(self::MOVIE_DETAIL_URL . rawurlencode($slug));
                $language = (string)($details['language'] ?? '');
                $hasEnglishSubs[$slug] = stripos($language, 'english subtitles') !== false;
            } catch (Throwable $e) {
                $errors++;
                $io?->warning(sprintf('  Movie detail failed for slug=%s: %s', $slug, $e->getMessage()));
                $hasEnglishSubs[$slug] = false;
            }
        }

        // Pass 3 — upsert
        foreach ($sources as $source) {
            $movies = $cinemaPayloads[(int)$source->id] ?? [];

            foreach ($movies as $movieData) {
                if (!is_array($movieData)) {
                    continue;
                }

                $title = trim((string)($movieData['title'] ?? ''));
                if ($title === '') {
                    continue;
                }

                $slug = trim((string)($movieData['slug'] ?? ''));
                $movieEngSubs = $hasEnglishSubs[$slug] ?? false;

                $movieEntity = null;

                foreach ((array)($movieData['sessions'] ?? []) as $sessionPayload) {
                    if (!is_array($sessionPayload)) {
                        continue;
                    }

                    $startTime = (string)($sessionPayload['date'] ?? '');
                    if ($startTime === '') {
                        continue;
                    }

                    try {
                        $startDateTime = new DateTimeImmutable($startTime);
                    } catch (Throwable) {
                        continue;
                    }

                    $sessionDateStr = $startDateTime->format('Y-m-d');
                    if ($sessionDateStr < $today || $sessionDateStr >= $cutoff) {
                        continue;
                    }

                    $captionTypes = $this->resolveCaptionTypes($sessionPayload, $movieEngSubs);
                    if ($captionTypes === []) {
                        continue;
                    }

                    if ($movieEntity === null) {
                        $movieEntity = $this->upsertMovie($movieData);
                    }
                    $moviesUpserted++;

                    foreach ($captionTypes as $captionType) {
                        $saved = $this->upsertSession(
                            movieId: (int)$movieEntity->id,
                            cinemaSourceId: (int)$source->id,
                            sourceChain: 'Palace',
                            captionType: $captionType,
                            startTime: $startTime,
                            bookingUrl: $this->buildBookingUrl($slug, (string)$source->cinema_url),
                            rawPayload: [
                                'movie' => $movieData,
                                'session' => $sessionPayload,
                                'source_cinema' => $source->cinema_name ?? null,
                            ]
                        );

                        if ($saved) {
                            $sessionsSaved++;
                        } else {
                            $sessionsSkipped++;
                        }
                    }
                }
            }
        }

        return [
            'sources_processed' => $sourcesProcessed,
            'requests_attempted' => $requestsAttempted,
            'movies_upserted' => $moviesUpserted,
            'sessions_saved' => $sessionsSaved,
            'sessions_skipped' => $sessionsSkipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function fetchCinemaSessions(string $url): array
    {
        $response = $this->http->get($url);
        if (!$response->isOk()) {
            throw new CakeException(sprintf('HTTP %s for %s', $response->getStatusCode(), $url));
        }

        $body = (string)$response->getStringBody();
        $start = strpos($body, self::NEXT_START_TAG);
        if ($start === false) {
            throw new CakeException('__NEXT_DATA__ block not found.');
        }
        $start += strlen(self::NEXT_START_TAG);
        $end = strpos($body, self::NEXT_END_TAG, $start);
        if ($end === false) {
            throw new CakeException('__NEXT_DATA__ closing tag not found.');
        }
        $jsonText = substr($body, $start, $end - $start);
        $data = json_decode($jsonText, true);
        if (!is_array($data)) {
            throw new CakeException('Failed to decode __NEXT_DATA__ JSON.');
        }

        $sessions = $data['props']['pageProps']['sessions'] ?? [];
        return is_array($sessions) ? $sessions : [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchJson(string $url): array
    {
        $response = $this->http->get($url);
        if (!$response->isOk()) {
            throw new CakeException(sprintf('HTTP %s for %s', $response->getStatusCode(), $url));
        }
        $json = $response->getJson();
        if (!is_array($json)) {
            throw new CakeException(sprintf('Non-JSON response for %s', $url));
        }
        return $json;
    }

    /**
     * @param array<string, mixed> $session
     * @return list<string>
     */
    protected function resolveCaptionTypes(array $session, bool $movieHasEnglishSubs): array
    {
        $types = [];

        if (($session['closeCaption'] ?? false) === true) {
            $types['Closed Captions'] = true;
        }

        $attribute = strtoupper(trim((string)($session['displayAttributeText'] ?? '')));
        if ($attribute === 'OPEN CAPTIONS') {
            $types['Open Captions'] = true;
        }

        if ($movieHasEnglishSubs) {
            $types['English Subtitles'] = true;
        }

        return array_keys($types);
    }

    protected function buildBookingUrl(string $slug, string $cinemaUrl): string
    {
        if ($slug === '') {
            return $cinemaUrl;
        }
        return 'https://www.palacecinemas.com.au/movies/' . $slug;
    }

    /**
     * @param array<string, mixed> $moviePayload
     */
    protected function upsertMovie(array $moviePayload): object
    {
        $title = trim((string)($moviePayload['title'] ?? ''));
        if ($title === '') {
            throw new CakeException('Movie payload does not include a title.');
        }

        $releaseDate = null;
        $releaseYear = null;

        $releasedAt = trim((string)($moviePayload['releaseDateUtc'] ?? ''));
        if ($releasedAt !== '') {
            try {
                $release = new DateTimeImmutable($releasedAt);
                $releaseDate = $release->format('Y-m-d');
                $releaseYear = (int)$release->format('Y');
            } catch (Throwable) {
                $releaseDate = null;
                $releaseYear = null;
            }
        }

        $existing = $this->movies
            ->find()
            ->where([
                'source_chain' => 'Palace',
                'title' => $title,
                'release_date IS' => $releaseDate,
            ])
            ->first();

        // Palace's `heroImage` field is a 1680x560 landscape banner, not a
        // portrait poster sheet. Storing it in poster_url puts the wrong
        // shape into a column the UI renders as a portrait card and
        // bypasses the TMDB fallback (resolveAndPersist skips any URL that
        // starts with http). So we leave poster_url empty for new Palace
        // rows and let `bin/cake backfill_tmdb_posters` populate it from
        // TMDB. Run with --refresh-all once to clear out legacy Palace
        // banner URLs already in the DB.
        $data = [
            'source_chain' => 'Palace',
            'title' => $title,
            'release_date' => $releaseDate,
            'release_year' => $releaseYear,
            'raw_payload' => json_encode(
                $moviePayload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
        ];

        if ($existing) {
            // Don't touch poster_url on existing rows; it's either already
            // a TMDB URL (good, keep it) or a legacy Palace banner URL
            // (cleaned up by `backfill_tmdb_posters --refresh-all`).
            $entity = $this->movies->patchEntity($existing, $data);
            return $this->movies->saveOrFail($entity);
        }

        // New row: explicitly empty poster_url so backfill picks it up.
        $slug = $this->buildUniqueSlug($title, $releaseYear);
        $entity = $this->movies->newEntity($data + ['slug' => $slug, 'poster_url' => '']);

        return $this->movies->saveOrFail($entity);
    }

    protected function buildUniqueSlug(string $title, ?int $releaseYear): string
    {
        $base = Text::slug($title);
        $base = strtolower($base !== '' ? $base : 'movie');

        if ($releaseYear !== null) {
            $base .= '-' . $releaseYear;
        }

        $slug = $base;
        $counter = 2;

        while ($this->movies->exists(['slug' => $slug])) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * @param array<string, mixed> $rawPayload
     */
    protected function upsertSession(
        int $movieId,
        int $cinemaSourceId,
        string $sourceChain,
        string $captionType,
        string $startTime,
        ?string $bookingUrl,
        array $rawPayload
    ): bool {
        if ($startTime === '') {
            throw new CakeException('Session payload does not include a date.');
        }

        $dateTime = new DateTimeImmutable($startTime);
        $sessionStart = $dateTime->format('Y-m-d H:i:s');
        $sessionDate = $dateTime->format('Y-m-d');
        $sessionTimeDisplay = $dateTime->format('g:i A');
        $sessionDay = $dateTime->format('D');
        $isoDateT = "'" . $dateTime->format('Y-m-d\TH:i:s');

        $existing = $this->movieSessions
            ->find()
            ->where([
                'movie_id' => $movieId,
                'cinema_source_id' => $cinemaSourceId,
                'session_start' => $sessionStart,
                'caption_type' => $captionType,
            ])
            ->first();

        $data = [
            'movie_id' => $movieId,
            'cinema_source_id' => $cinemaSourceId,
            'chain' => $sourceChain,
            'caption_type' => $captionType,
            'session_start' => $sessionStart,
            'session_date' => $sessionDate,
            'session_time_display' => $sessionTimeDisplay,
            'session_day' => $sessionDay,
            'booking_url' => $bookingUrl,
            'iso_date_t' => $isoDateT,
            'is_accessible' => true,
            'raw_payload' => json_encode(
                $rawPayload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
        ];

        if ($existing) {
            $entity = $this->movieSessions->patchEntity($existing, $data);
            $this->movieSessions->saveOrFail($entity);
            return false;
        }

        $entity = $this->movieSessions->newEntity($data);
        $this->movieSessions->saveOrFail($entity);
        return true;
    }
}
