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

class EventCinemaScraperService
{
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
                'User-Agent' => 'HearAndSee/1.0 Event Scraper',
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
                'chain' => 'Event',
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
                'No active Event cinema sources with cinema_sessions_url were found in cinema_sources.'
            );
        }

        $dates = [];
        $today = Date::today();
        for ($i = 0; $i < $days; $i++) {
            $dates[] = $today->addDays($i)->format('Y-m-d');
        }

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

            foreach ($dates as $date) {
                $requestsAttempted++;
                $callUrl = $this->appendDateParam((string)$source->cinema_sessions_url, $date);

                $io?->out('  Fetching: ' . $callUrl, 1);

                try {
                    if ($delaySeconds > 0) {
                        sleep($delaySeconds);
                    }

                    $payload = $this->fetchJson($callUrl);
                    $moviePayloads = (array)($payload['Data']['Movies'] ?? []);

                    foreach ($moviePayloads as $moviePayload) {
                        if (!is_array($moviePayload)) {
                            continue;
                        }

                        $movieEntity = $this->upsertMovie($moviePayload);
                        $moviesUpserted++;

                        $cinemaModels = (array)($moviePayload['CinemaModels'] ?? []);
                        foreach ($cinemaModels as $cinemaModel) {
                            if (!is_array($cinemaModel)) {
                                continue;
                            }

                            $sessions = (array)($cinemaModel['Sessions'] ?? []);
                            foreach ($sessions as $sessionPayload) {
                                if (!is_array($sessionPayload)) {
                                    continue;
                                }

                                $captionTypes = $this->extractCaptionTypes((array)($sessionPayload['Attributes'] ?? []));
                                if ($captionTypes === []) {
                                    continue;
                                }

                                foreach ($captionTypes as $captionType) {
                                    $saved = $this->upsertSession(
                                        movieId: (int)$movieEntity->id,
                                        cinemaSourceId: (int)$source->id,
                                        sourceChain: 'Event',
                                        captionType: $captionType,
                                        startTime: (string)($sessionPayload['StartTime'] ?? ''),
                                        bookingUrl: (string)($sessionPayload['BookingUrl'] ?? $source->cinema_url ?? ''),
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
                        }
                    }
                } catch (Throwable $e) {
                    $errors++;
                    $io?->warning(sprintf(
                        '  Failed on cinema source #%d, date %s: %s',
                        (int)$source->id,
                        $date,
                        $e->getMessage()
                    ));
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

    protected function appendDateParam(string $baseUrl, string $date): string
    {
        $separator = str_contains($baseUrl, '?') ? '&' : '?';
        return $baseUrl . $separator . 'date=' . rawurlencode($date);
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchJson(string $url): array
    {
        $response = $this->http->get($url);

        if (!$response->isOk()) {
            throw new CakeException(sprintf(
                'HTTP %s returned for %s',
                $response->getStatusCode(),
                $url
            ));
        }

        /** @var array<string, mixed>|null $json */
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
     * @param array<int, mixed> $attributes
     * @return list<string>
     */
    protected function extractCaptionTypes(array $attributes): array
    {
        // Event's attribute objects expose Code (short id) + sometimes
        // Description. We match on Code for the canonical paths and fall
        // back to a substring search on Description so a rename upstream
        // doesn't silently drop sessions. AD + SS were missing here before
        // - Event has plenty of both (164 AD / 0 SS at last count).
        $types = [];
        foreach ($attributes as $attribute) {
            if (!is_array($attribute)) {
                continue;
            }

            $code   = trim((string)($attribute['Code'] ?? ''));
            $desc   = strtolower(trim((string)($attribute['Description'] ?? $attribute['Name'] ?? '')));

            if ($code === 'CC' || str_contains($desc, 'closed cap')) {
                $types['Closed Captions'] = true;
            }
            if ($code === 'ENG SUBS' || str_contains($desc, 'english sub') || str_contains($desc, 'eng sub')) {
                $types['English Subtitles'] = true;
            }
            if ($code === 'Open Captions' || $code === 'OC' || str_contains($desc, 'open cap')) {
                $types['Open Captions'] = true;
            }
            if ($code === 'AD' || str_contains($desc, 'audio descrip')) {
                $types['Audio Description'] = true;
            }
            if ($code === 'SS' || str_contains($desc, 'sensory')) {
                $types['Sensory Screening'] = true;
            }
        }

        return array_keys($types);
    }

    /**
     * @param array<string, mixed> $moviePayload
     */
    protected function upsertMovie(array $moviePayload): object
    {
        $title = trim((string)($moviePayload['Name'] ?? ''));
        if ($title === '') {
            throw new CakeException('Movie payload does not include a Name.');
        }

        $releaseDate = null;
        $releaseYear = null;

        $releasedAt = trim((string)($moviePayload['ReleasedAt'] ?? ''));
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
                'source_chain' => 'Event',
                'title' => $title,
                'release_date IS' => $releaseDate,
            ])
            ->first();

        $data = [
            'source_chain' => 'Event',
            'title' => $title,
            'poster_url' => (string)($moviePayload['PosterUrl'] ?? ''),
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
            throw new CakeException('Session payload does not include a StartTime.');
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
