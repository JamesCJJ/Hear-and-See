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

class HoytsCinemaScraperService
{
    protected const MOVIES_URL = 'https://apim.hoyts.com.au/au/cinemaapi/api/movies';
    protected const POSTER_BASE_URL = 'https://imgix.hoyts.com.au/';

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
                'User-Agent' => 'HearAndSee/1.0 Hoyts Scraper',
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
                'chain' => 'Hoyts',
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
                'No active Hoyts cinema sources with cinema_sessions_url were found in cinema_sources.'
            );
        }

        $io?->out('Fetching Hoyts movie catalogue...');
        $movieIndex = $this->fetchMovieIndex();
        $io?->out(sprintf('  Indexed %d movies by vistaId.', count($movieIndex)));

        // Use ISO-date strings for the window check; lexical compare is
        // unambiguous and avoids any Cake/Chronos Date comparison-operator
        // quirks across PHP/Cake versions.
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
            $io?->out(sprintf(
                '[Cinema %d] %s',
                (int)$source->id,
                (string)$source->cinema_name
            ));

            $callUrl = (string)$source->cinema_sessions_url;
            $requestsAttempted++;
            $io?->out('  Fetching: ' . $callUrl, 1);

            try {
                if ($delaySeconds > 0) {
                    sleep($delaySeconds);
                }

                $sessionsPayload = $this->fetchJsonArray($callUrl);

                foreach ($sessionsPayload as $sessionPayload) {
                    if (!is_array($sessionPayload)) {
                        continue;
                    }

                    if (($sessionPayload['disabled'] ?? false) === true) {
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

                    // One Hoyts session can carry multiple accessibility
                    // tags (e.g. CC + AD on the same showing). Older code
                    // here returned the first match and threw the rest away.
                    // Now we write one DB row per type so /sessions can
                    // filter accurately and AD/SS surface in the counts.
                    $captionTypes = $this->extractCaptionTypes((array)($sessionPayload['originalTags'] ?? []));
                    if ($captionTypes === []) {
                        continue;
                    }

                    $vistaId = (string)($sessionPayload['movieId'] ?? '');
                    if ($vistaId === '' || !isset($movieIndex[$vistaId])) {
                        continue;
                    }

                    $moviePayload = $movieIndex[$vistaId];

                    $movieEntity = $this->upsertMovie($moviePayload);
                    $moviesUpserted++;

                    foreach ($captionTypes as $captionType) {
                        $saved = $this->upsertSession(
                            movieId: (int)$movieEntity->id,
                            cinemaSourceId: (int)$source->id,
                            sourceChain: 'Hoyts',
                            captionType: $captionType,
                            startTime: $startTime,
                            bookingUrl: (string)($source->cinema_url ?? ''),
                            rawPayload: [
                                'movie' => $moviePayload,
                                'session' => $sessionPayload,
                                'source_cinema' => $source->cinema_name ?? null,
                                'call_url' => $callUrl,
                            ]
                        );

                        if ($saved) {
                            $sessionsSaved++;
                        } else {
                            $sessionsSkipped++;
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
     * @return array<string, array<string, mixed>>
     */
    protected function fetchMovieIndex(): array
    {
        $payload = $this->fetchJsonArray(self::MOVIES_URL);

        // Hoyts sometimes lists multiple Vista codes per movie joined with commas
        // (e.g. "HO00008129,HO00011223" for re-releases). Sessions reference one
        // of those codes individually, so we register each piece as its own key.
        $index = [];
        foreach ($payload as $movie) {
            if (!is_array($movie)) {
                continue;
            }
            $vistaIdRaw = (string)($movie['vistaId'] ?? '');
            if ($vistaIdRaw === '') {
                continue;
            }
            foreach (explode(',', $vistaIdRaw) as $piece) {
                $piece = trim($piece);
                if ($piece !== '') {
                    $index[$piece] = $movie;
                }
            }
        }

        return $index;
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
     * @param list<mixed> $tags
     * @return list<string>
     */
    protected function extractCaptionTypes(array $tags): array
    {
        // Hoyts tags come through verbatim from the booking system. The
        // canonical short codes the site itself shows are CC / OC / AD / SS,
        // but we substring-match the longer words too so any future rename
        // doesn't silently drop sessions.
        $found = [];
        foreach ($tags as $tag) {
            $code = trim((string)$tag);
            $low  = strtolower($code);

            if ($code === 'CC' || str_contains($low, 'closed cap')) {
                $found['Closed Captions'] = true;
            }
            if ($code === 'OC' || str_contains($low, 'open cap')) {
                $found['Open Captions'] = true;
            }
            if ($code === 'AD' || str_contains($low, 'audio descrip')) {
                $found['Audio Description'] = true;
            }
            if ($code === 'SS' || str_contains($low, 'sensory')) {
                $found['Sensory Screening'] = true;
            }
        }

        return array_keys($found);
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
                'source_chain' => 'Hoyts',
                'title' => $title,
                'release_date IS' => $releaseDate,
            ])
            ->first();

        $posterPath = trim((string)($moviePayload['posterImage'] ?? ''));
        $posterUrl = $posterPath === '' ? '' : self::POSTER_BASE_URL . ltrim($posterPath, '/');

        $data = [
            'source_chain' => 'Hoyts',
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
