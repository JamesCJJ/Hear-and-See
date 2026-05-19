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

class VillageCinemaScraperService
{
    protected const ALGOLIA_BASE = 'https://31xt513at5-dsn.algolia.net/1/indexes/sessions_prod/query';
    protected const ALGOLIA_APP_ID = '31XT513AT5';
    protected const ALGOLIA_API_KEY = 'c32765bfd13f88a749a4f07d014a7e23';
    protected const ALGOLIA_AGENT = 'Algolia for JavaScript (5.46.2); Search (5.46.2); Browser';
    protected const HITS_PER_PAGE = 1000;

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
                'Accept' => 'application/json',
                'Content-Type' => 'text/plain',
                'Origin' => 'https://villagecinemas.com.au',
                'User-Agent' => 'HearAndSee/1.0 Village Scraper',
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
                'chain' => 'Village',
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
                'No active Village cinema sources with cinema_sessions_url were found in cinema_sources.'
            );
        }

        $startTs = time();
        $endTs = $startTs + ($days * 86400);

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

            $cinemaId = $this->extractCinemaId((string)$source->cinema_sessions_url);
            if ($cinemaId === null) {
                $errors++;
                $io?->warning(sprintf(
                    '  Could not extract cinemaId from %s',
                    (string)$source->cinema_sessions_url
                ));
                continue;
            }

            $requestsAttempted++;
            $io?->out("  Algolia query for cinemaId={$cinemaId}", 1);

            try {
                if ($delaySeconds > 0) {
                    sleep($delaySeconds);
                }

                $hits = $this->fetchHits($cinemaId, $startTs, $endTs);

                foreach ($hits as $hit) {
                    if (!is_array($hit)) {
                        continue;
                    }

                    $movieData = (array)($hit['movie'] ?? []);
                    $title = trim((string)($movieData['title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }

                    $startTime = (string)($hit['showtime'] ?? '');
                    if ($startTime === '') {
                        continue;
                    }

                    $captionTypes = $this->extractCaptionTypes((array)($hit['secondaryAttributes'] ?? []));
                    if ($captionTypes === []) {
                        continue;
                    }

                    $movieEntity = $this->upsertMovie($movieData);
                    $moviesUpserted++;

                    foreach ($captionTypes as $captionType) {
                        $saved = $this->upsertSession(
                            movieId: (int)$movieEntity->id,
                            cinemaSourceId: (int)$source->id,
                            sourceChain: 'Village',
                            captionType: $captionType,
                            startTime: $startTime,
                            bookingUrl: (string)($source->cinema_url ?? ''),
                            rawPayload: [
                                'movie' => $movieData,
                                'session' => $hit,
                                'source_cinema' => $source->cinema_name ?? null,
                                'cinema_id' => $cinemaId,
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

    protected function extractCinemaId(string $url): ?string
    {
        $parts = parse_url($url);
        if (!isset($parts['query'])) {
            return null;
        }
        parse_str((string)$parts['query'], $qs);
        $cinemaId = isset($qs['cinemaId']) ? trim((string)$qs['cinemaId']) : '';

        return $cinemaId === '' ? null : $cinemaId;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function fetchHits(string $cinemaId, int $startTs, int $endTs): array
    {
        $algoliaParams = sprintf(
            'facetFilters=[["cinema.cinemaId:%s "]]&numericFilters=[["timestamp.sessionStart >= %d","timestamp.sessionStart <= %d "]]&hitsPerPage=%d',
            $cinemaId,
            $startTs,
            $endTs,
            self::HITS_PER_PAGE
        );

        $body = json_encode(['params' => $algoliaParams], JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new CakeException('Failed to encode Algolia request body.');
        }

        $url = self::ALGOLIA_BASE . '?' . http_build_query([
            'x-algolia-agent' => self::ALGOLIA_AGENT,
            'x-algolia-api-key' => self::ALGOLIA_API_KEY,
            'x-algolia-application-id' => self::ALGOLIA_APP_ID,
        ]);

        $response = $this->http->post($url, $body);

        if (!$response->isOk()) {
            throw new CakeException(sprintf(
                'HTTP %s returned for Algolia query (cinemaId=%s)',
                $response->getStatusCode(),
                $cinemaId
            ));
        }

        $json = $response->getJson();
        if (!is_array($json)) {
            throw new CakeException(sprintf(
                'Response was not valid JSON for Algolia query (cinemaId=%s)',
                $cinemaId
            ));
        }

        $hits = $json['hits'] ?? [];
        return is_array($hits) ? $hits : [];
    }

    /**
     * @param list<mixed> $attributes
     * @return list<string>
     */
    protected function extractCaptionTypes(array $attributes): array
    {
        // Village's vistaAttributeCode is the canonical identifier; the
        // accompanying `type` segment ("Accessibility" / "Language" / etc.)
        // keeps us from confusing e.g. "CC" the format with "CC" something
        // else. AD + OC + SS were missing here before - Village reportedly
        // does ~143 AD sessions and the odd OC, so the scraper was hiding
        // real bookable content.
        $found = [];
        foreach ($attributes as $attr) {
            if (!is_array($attr)) {
                continue;
            }
            $code = trim((string)($attr['vistaAttributeCode'] ?? ''));
            $type = trim((string)($attr['type'] ?? ''));
            $desc = strtolower(trim((string)($attr['description'] ?? $attr['name'] ?? '')));

            if ($type === 'Accessibility') {
                if ($code === 'CC' || str_contains($desc, 'closed cap')) {
                    $found['Closed Captions'] = true;
                }
                if ($code === 'OC' || str_contains($desc, 'open cap')) {
                    $found['Open Captions'] = true;
                }
                if ($code === 'AD' || str_contains($desc, 'audio descrip')) {
                    $found['Audio Description'] = true;
                }
                if ($code === 'SS' || str_contains($desc, 'sensory')) {
                    $found['Sensory Screening'] = true;
                }
            }
            if ($code === 'English' && $type === 'Language') {
                $found['English Subtitles'] = true;
            }
        }

        return array_keys($found);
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
                'source_chain' => 'Village',
                'title' => $title,
                'release_date IS' => $releaseDate,
            ])
            ->first();

        $posterUrl = '';
        $poster = $moviePayload['poster'] ?? null;
        if (is_array($poster)) {
            $image = $poster['image'] ?? null;
            if (is_array($image)) {
                $posterUrl = trim((string)($image['url'] ?? ''));
            }
        }

        $data = [
            'source_chain' => 'Village',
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
            throw new CakeException('Session payload does not include a showtime.');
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
