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
 * MovingStory Cinemas (Classic, Lido, Cameo, Ritz) each expose the same
 * /api/movies/now-showing endpoint on their own domain. Each response is
 * a flat list of movies with sessions inlined per movie. Caption signals
 * live in the per-session `attributes` array.
 */
class MovingStoryCinemaScraperService
{
    /**
     * All four MovingStory cinemas (Classic, Lido, Cameo, Ritz) share a
     * single imgix-backed CDN for movie posters. Their per-cinema domains
     * (e.g. ritzcinemas.com.au) do not serve poster files - those return
     * 404. Confirmed by inspecting what the public movie pages actually
     * load.
     */
    protected const POSTER_CDN_BASE = 'https://movingstory-prod.imgix.net/';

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
                'Accept' => 'application/json, text/plain, */*',
                'User-Agent' => 'HearAndSee/1.0 MovingStory Scraper',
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
                'chain' => 'MovingStory',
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
                'No active MovingStory cinema sources with cinema_sessions_url were found in cinema_sources.'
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

        foreach ($sources as $source) {
            $sourcesProcessed++;
            $url = (string)$source->cinema_sessions_url;
            $cinemaUrl = rtrim((string)$source->cinema_url, '/');
            $io?->out(sprintf('[Cinema %d] %s', (int)$source->id, (string)$source->cinema_name));
            $io?->out('  Fetching: ' . $url, 1);
            $requestsAttempted++;

            try {
                if ($delaySeconds > 0) {
                    sleep($delaySeconds);
                }

                $movies = $this->fetchJsonArray($url);

                foreach ($movies as $moviePayload) {
                    if (!is_array($moviePayload)) {
                        continue;
                    }

                    $title = trim((string)($moviePayload['name'] ?? ''));
                    if ($title === '') {
                        continue;
                    }

                    $movieEntity = null;

                    foreach ((array)($moviePayload['sessions'] ?? []) as $sessionPayload) {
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

                        $captionTypes = $this->extractCaptionTypes((array)($sessionPayload['attributes'] ?? []));
                        if ($captionTypes === []) {
                            continue;
                        }

                        if ($movieEntity === null) {
                            $movieEntity = $this->upsertMovie($moviePayload);
                        }
                        $moviesUpserted++;

                        $sessionLink = trim((string)($sessionPayload['link'] ?? ''));
                        $bookingUrl = $sessionLink === ''
                            ? $cinemaUrl
                            : $cinemaUrl . (str_starts_with($sessionLink, '/') ? '' : '/') . $sessionLink;

                        foreach ($captionTypes as $captionType) {
                            $saved = $this->upsertSession(
                                movieId: (int)$movieEntity->id,
                                cinemaSourceId: (int)$source->id,
                                sourceChain: 'MovingStory',
                                captionType: $captionType,
                                startTime: $startTime,
                                bookingUrl: $bookingUrl,
                                rawPayload: [
                                    'movie' => $moviePayload,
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
            } catch (Throwable $e) {
                $errors++;
                $io?->warning(sprintf(
                    '  Failed on cinema source #%d: %s',
                    (int)$source->id,
                    $e->getMessage()
                ));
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
     * @return list<mixed>
     */
    protected function fetchJsonArray(string $url): array
    {
        $response = $this->http->get($url);

        if (!$response->isOk()) {
            throw new CakeException(sprintf(
                'HTTP %s returned for %s',
                $response->getStatusCode(),
                $url
            ));
        }

        $json = $response->getJson();

        if (!is_array($json)) {
            throw new CakeException(sprintf(
                'Response was not valid JSON for %s',
                $url
            ));
        }

        return $json;
    }

    /**
     * @param list<mixed> $attributes
     * @return list<string>
     */
    protected function extractCaptionTypes(array $attributes): array
    {
        $types = [];
        foreach ($attributes as $attr) {
            $code = trim((string)$attr);
            if ($code === 'OCaptions') {
                $types['Open Captions'] = true;
            } elseif ($code === 'SUBTITLED') {
                $types['English Subtitles'] = true;
            }
        }

        return array_keys($types);
    }

    /**
     * @param array<string, mixed> $moviePayload
     */
    protected function upsertMovie(array $moviePayload): object
    {
        $title = trim((string)($moviePayload['name'] ?? ''));
        if ($title === '') {
            throw new CakeException('Movie payload does not include a name.');
        }

        $releaseDate = null;
        $releaseYear = null;

        $releasedAt = trim((string)($moviePayload['releaseDate'] ?? ''));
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
                'source_chain' => 'MovingStory',
                'title' => $title,
                'release_date IS' => $releaseDate,
            ])
            ->first();

        $posterPath = trim((string)($moviePayload['posterImage'] ?? ''));
        $posterUrl = '';
        if ($posterPath !== '') {
            $posterUrl = str_starts_with($posterPath, 'http')
                ? $posterPath
                : self::POSTER_CDN_BASE . ltrim($posterPath, '/');
        }

        $data = [
            'source_chain' => 'MovingStory',
            'title' => $title,
            'poster_url' => $posterUrl,
            'release_date' => $releaseDate,
            'release_year' => $releaseYear,
            'raw_payload' => json_encode(
                $moviePayload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
        ];

        if ($existing) {
            $entity = $this->movies->patchEntity($existing, $data);
            return $this->movies->saveOrFail($entity);
        }

        $slug = $this->buildUniqueSlug($title, $releaseYear);
        $entity = $this->movies->newEntity($data + ['slug' => $slug]);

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
