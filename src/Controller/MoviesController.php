<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\TmdbPosterService;
use Cake\Datasource\FactoryLocator;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;

class MoviesController extends AppController
{
    /**
     * Build a real movie detail record from database only.
     *
     * @return array<string, mixed>|null
     */
    private function getMovieFromDatabase(string $slug): ?array
    {
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');
        } catch (\Throwable) {
            return null;
        }

        try {
            $movie = $movies->find()
                ->where(['slug' => $slug])
                ->first();

            if (!$movie) {
                return null;
            }

            $sessions = $movieSessions->find()
                ->contain(['CinemaSources' => ['strategy' => 'select']])
                ->where([
                    'movie_id' => $movie->id,
                    'session_start >=' => date('Y-m-d H:i:s'),
                ])
                ->orderByAsc('session_start')
                ->all()
                ->toList();

            $captionTypes = [];
            $cinemas = [];

            foreach ($sessions as $session) {
                if (!empty($session->caption_type)) {
                    $captionTypes[] = (string)$session->caption_type;
                }

                if (!empty($session->cinema_source) && !empty($session->cinema_source->cinema_name)) {
                    $cinemas[] = (string)$session->cinema_source->cinema_name;
                }
            }

            $captionTypes = array_values(array_unique(array_filter($captionTypes)));
            $cinemas = array_values(array_unique(array_filter($cinemas)));

            $poster = (new TmdbPosterService())->posterUrlOrPlaceholder(
                (string)($movie->title ?? ''),
                (string)($movie->poster_url ?? '')
            );

            $runtime        = '';
            $language       = 'English';
            $synopsis       = '';
            $summary        = '';
            $rating         = '';
            $contentWarning = '';
            $genres         = [];
            $director       = '';
            $mainCast       = '';
            $releaseDateDisplay = '';
            $trailerUrl     = '';

            if (!empty($movie->raw_payload)) {
                $payload = json_decode((string)$movie->raw_payload, true);

                if (is_array($payload)) {
                    if (!empty($payload['RunningTime'])) {
                        $runtime = (string)$payload['RunningTime'] . ' min';
                    }
                    if (!empty($payload['Synopsis'])) {
                        $synopsis = (string)$payload['Synopsis'];
                    }
                    if (!empty($payload['ShortSynopsis'])) {
                        $summary = (string)$payload['ShortSynopsis'];
                    } elseif (!empty($payload['Synopsis'])) {
                        $summary = mb_strimwidth(strip_tags((string)$payload['Synopsis']), 0, 180, '...');
                    }
                    foreach (['Rating', 'RatingCode', 'classification'] as $rk) {
                        if (!empty($payload[$rk]) && is_string($payload[$rk])) {
                            $rating = $payload[$rk];
                            break;
                        }
                    }
                    if (!empty($payload['BannerText']) && is_string($payload['BannerText'])) {
                        $contentWarning = $payload['BannerText'];
                    }
                    // Genres
                    if (!empty($payload['MovieGenres']) && is_array($payload['MovieGenres'])) {
                        foreach ($payload['MovieGenres'] as $g) {
                            if (!empty($g['Name'])) { $genres[] = $g['Name']; }
                        }
                    } elseif (!empty($payload['Genres']) && is_array($payload['Genres'])) {
                        foreach ($payload['Genres'] as $g) {
                            $genres[] = is_array($g) ? ($g['Name'] ?? '') : (string)$g;
                        }
                    }
                    $genres = array_values(array_filter($genres));
                    // Director
                    if (!empty($payload['Director'])) {
                        $director = is_array($payload['Director'])
                            ? implode(', ', $payload['Director'])
                            : (string)$payload['Director'];
                    }
                    // Cast
                    if (!empty($payload['MainCast'])) {
                        $mainCast = is_array($payload['MainCast'])
                            ? implode(', ', $payload['MainCast'])
                            : (string)$payload['MainCast'];
                    }
                    // Release date display
                    if (!empty($payload['ReleasedAt'])) {
                        try {
                            $releaseDateDisplay = (new \DateTime((string)$payload['ReleasedAt']))->format('j M Y');
                        } catch (\Throwable) {}
                    }
                    // Trailer
                    if (!empty($payload['VimeoId'])) {
                        $trailerUrl = 'https://vimeo.com/' . $payload['VimeoId'];
                    }
                }
            }

            if (preg_match('/\(([^)]+)\)$/', (string)$movie->title, $matches)) {
                $possibleLanguage = trim((string)$matches[1]);
                if ($possibleLanguage !== '' && !is_numeric($possibleLanguage)) {
                    $language = $possibleLanguage;
                }
            }

            $bookingUrl = 'https://www.eventcinemas.com.au/';
            if (!empty($sessions) && !empty($sessions[0]->booking_url)) {
                $bookingUrl = (string)$sessions[0]->booking_url;
            }

            return [
                'id'                 => (int)$movie->id,
                'slug'               => (string)$movie->slug,
                'title'              => (string)$movie->title,
                'poster'             => $poster,
                'poster_alt'         => 'Poster for ' . (string)$movie->title,
                'caption_types'      => $captionTypes !== [] ? $captionTypes : ['Accessible Session'],
                'summary'            => $summary,
                'synopsis'           => $synopsis,
                'cinemas'            => $cinemas,
                'language'           => $language,
                'runtime'            => $runtime,
                'rating'             => $rating,
                'content_warning'    => $contentWarning,
                'genres'             => $genres,
                'director'           => $director,
                'main_cast'          => $mainCast,
                'release_date'       => $releaseDateDisplay,
                'trailer_url'        => $trailerUrl,
                'booking_url'        => $bookingUrl,
                'release_year'       => !empty($movie->release_year) ? (string)$movie->release_year : '',
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Get sessions for one movie, with optional filters.
     * Shows all sessions (past + future) by default so the page is always
     * populated even when no upcoming sessions exist.
     *
     * @param array<string, mixed> $filters  Keys: date, cinema_id, state, accessibility (array)
     * @return list<array<string, mixed>>
     */
    private function getUpcomingSessionsForMovie(int $movieId, int $limit = 200, array $filters = []): array
    {
        try {
            $movieSessions      = FactoryLocator::get('Table')->get('MovieSessions');
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');

            $conditions = ['movie_id' => $movieId];

            // Phase 12: hide sessions that have already started. No one
            // books a session that happened an hour ago (the booking
            // links are dead anyway). The movie-detail page only shows
            // future sessions.
            $conditions['session_start >='] = date('Y-m-d H:i:s');

            // Date filter
            $dateFilter = trim((string)($filters['date'] ?? ''));
            if ($dateFilter !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
                $conditions['session_date'] = $dateFilter;
            }

            // Cinema / state filter
            $cinemaId   = trim((string)($filters['cinema_id'] ?? ''));
            $stateCode  = trim((string)($filters['state'] ?? ''));
            if ($cinemaId !== '' || $stateCode !== '') {
                $cCond = [];
                if ($cinemaId !== '')  { $cCond['id']         = $cinemaId; }
                if ($stateCode !== '') { $cCond['state_code'] = $stateCode; }
                // Materialise - see SessionsController for why subquery IN
                // is catastrophically slow here.
                $cinemaIds = $cinemaSourcesTable->find()->select(['id'])->where($cCond)
                    ->all()->extract('id')->toList();
                $conditions['cinema_source_id IN'] = $cinemaIds;
            }

            // Accessibility / caption type filter
            $accessibility = (array)($filters['accessibility'] ?? []);
            $accessibility = array_values(array_filter($accessibility));
            if (!empty($accessibility)) {
                $capOr = [];
                foreach ($accessibility as $a) {
                    $capOr[] = ['caption_type LIKE' => '%' . $a . '%'];
                }
                $conditions[] = ['OR' => $capOr];
            }

            $rows = $movieSessions->find()
                ->contain(['CinemaSources' => ['strategy' => 'select']])
                ->where($conditions)
                ->orderByDesc('session_start')
                ->limit($limit)
                ->all()
                ->toList();

            // Sort ascending for display
            usort($rows, fn($a, $b) => strcmp(
                (string)$a->session_start,
                (string)$b->session_start
            ));

            $today    = date('Y-m-d');
            $tomorrow = date('Y-m-d', strtotime('+1 day'));
            $out      = [];

            foreach ($rows as $row) {
                $sessionStart = $row->session_start instanceof DateTime
                    ? $row->session_start
                    : new DateTime((string)$row->session_start);

                $sessionDay = $sessionStart->format('Y-m-d');
                if ($sessionDay === $today) {
                    $dateLabel = 'Today';
                } elseif ($sessionDay === $tomorrow) {
                    $dateLabel = 'Tomorrow';
                } else {
                    $dateLabel = $sessionStart->format('D, j M');
                }

                $cinemaName    = (string)($row->cinema_source->cinema_name ?? 'Unknown cinema');
                $suburbOrState = trim((string)($row->cinema_source->state_code ?? ''));
                if ($suburbOrState === '') { $suburbOrState = 'VIC'; }

                $out[] = [
                    'id'                   => (int)$row->id,
                    'date'                 => $dateLabel,
                    'time'                 => (string)($row->session_time_display ?: $sessionStart->format('g:i A')),
                    'caption'              => (string)($row->caption_type ?? ''),
                    'cinema'               => $cinemaName,
                    'cinema_source_id'     => (int)$row->cinema_source_id,
                    'suburb'               => $suburbOrState,
                    'booking_url'          => (string)($row->booking_url ?? ''),
                    'is_accessible'        => !empty($row->is_accessible),
                    'session_date'         => $sessionDay,
                    'session_time_display' => (string)($row->session_time_display ?? ''),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array{rating: string, runtime: string} */
    private function extractMovieMeta(string $rawPayload): array
    {
        $rating  = '';
        $runtime = '';
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            return compact('rating', 'runtime');
        }
        foreach (['Rating', 'RatingCode', 'classification', 'Classification', 'rating'] as $k) {
            if (!empty($payload[$k]) && is_string($payload[$k])) {
                $rating = $payload[$k];
                break;
            }
        }
        foreach (['RunningTime', 'Duration', 'duration', 'runtime'] as $k) {
            if (!empty($payload[$k])) {
                $raw     = (string)$payload[$k];
                $runtime = is_numeric($raw) ? $raw . ' min' : $raw;
                break;
            }
        }
        return compact('rating', 'runtime');
    }

    public function index(): void
    {
        try {
            $moviesTable        = FactoryLocator::get('Table')->get('Movies');
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');

            $q             = trim((string)$this->request->getQuery('q'));
            $ratingFilter  = $this->request->getQuery('rating', []);
            $genreFilter   = $this->request->getQuery('genre', []);
            $dateFilter    = trim((string)$this->request->getQuery('date'));
            $stateFilter   = trim((string)$this->request->getQuery('state'));
            // chain + cinema accept scalars + #14 multi-select arrays.
            $multiQuery = function (string $name): array {
                $raw = $this->request->getQuery($name);
                if (is_array($raw)) {
                    return array_values(array_filter($raw, fn($v) => is_string($v) && trim($v) !== ''));
                }
                $scalar = trim((string)$raw);
                return $scalar === '' ? [] : [$scalar];
            };
            $cinemaFilter = $multiQuery('cinema');
            $chainFilter  = $multiQuery('chain');

            if (!is_array($ratingFilter))  { $ratingFilter  = [$ratingFilter]; }
            if (!is_array($genreFilter))   { $genreFilter   = [$genreFilter]; }
            $ratingFilter = array_values(array_filter($ratingFilter, fn($v) => is_string($v) && $v !== ''));
            $genreFilter  = array_values(array_filter($genreFilter,  fn($v) => is_string($v) && $v !== ''));

            // Same accessibility three-state contract as /sessions:
            //   absent → default to ['Open Captions']
            //   present + non-empty → use as filter
            //   present + empty (user unticked everything) → return zero rows
            // Template emits a hidden <input name="accessibility[]" value="">
            // so an empty form submission still arrives as an empty array.
            $rawAccessibility   = $this->request->getQuery('accessibility');
            $accessibilityInUrl = $rawAccessibility !== null;
            $captionFilter      = [];
            if (is_array($rawAccessibility)) {
                $captionFilter = array_values(array_filter($rawAccessibility, fn($v) => is_string($v) && $v !== ''));
            } elseif (is_string($rawAccessibility) && $rawAccessibility !== '') {
                $captionFilter = [$rawAccessibility];
            }
            if (!$accessibilityInUrl) {
                $captionFilter = ['Open Captions'];
            }

            $now   = date('Y-m-d H:i:s');
            $today = date('Y-m-d');

            // If accessibility was provided but empty, short-circuit: no
            // movies. /movies has no movie/cinema narrowing escape hatch
            // because it IS the browse page.
            if ($accessibilityInUrl && $captionFilter === []) {
                $this->set(compact('q', 'ratingFilter', 'genreFilter', 'captionFilter', 'dateFilter', 'stateFilter', 'cinemaFilter'));
                $this->set('movies', []);
                $this->set('states', []);
                $this->set('cinemasList', []);
                $this->set('dateOptions', []);
                $this->set('sort', (string)$this->request->getQuery('sort', 'alpha'));
                return;
            }

            $sessionConditions = ['session_start >=' => $now];

            if (!empty($captionFilter)) {
                $captionOr = [];
                foreach ($captionFilter as $c) {
                    $captionOr[] = ['caption_type LIKE' => '%' . $c . '%'];
                }
                if (!empty($captionOr)) {
                    $sessionConditions[] = ['OR' => $captionOr];
                }
            }

            if ($dateFilter !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
                $sessionConditions['session_date'] = $dateFilter;
                if ($dateFilter !== $today) {
                    unset($sessionConditions['session_start >=']);
                }
            }

            $cinemaConditions = [];
            if ($stateFilter !== '')      { $cinemaConditions['state_code'] = $stateFilter; }
            if (!empty($cinemaFilter))    { $cinemaConditions['id IN'] = $cinemaFilter; }
            if (!empty($chainFilter))     { $cinemaConditions['chain IN'] = $chainFilter; }
            if (!empty($cinemaConditions)) {
                // Materialise - same subquery-IN trap as SessionsController.
                $cinemaIds = $cinemaSourcesTable->find()->select(['id'])->where($cinemaConditions)
                    ->all()->extract('id')->toList();
                $sessionConditions['cinema_source_id IN'] = $cinemaIds;
            }

            $movieConditions = [];
            if ($q !== '') { $movieConditions['title LIKE'] = '%' . $q . '%'; }

            $sort       = trim((string)$this->request->getQuery('sort', 'alpha'));
            $orderField = match($sort) {
                'year_desc'  => ['release_year' => 'DESC'],
                'year_asc'   => ['release_year' => 'ASC'],
                'alpha-desc' => ['title' => 'DESC'],
                default      => ['title' => 'ASC'],
            };

            // Phase 12 follow-up: every movie shown in the public listing
            // must have at least one upcoming session. Otherwise a movie
            // that stopped airing months ago (or had all its sessions
            // wiped via xlsx import) hangs around as a dead listing
            // with no bookable rows. $sessionConditions always includes
            // session_start >= now, plus whatever the user filtered on,
            // so the subquery is correct in both filtered and unfiltered
            // states.
            $moviesQuery = $moviesTable->find()
                ->where($movieConditions)
                ->where([
                    'id IN' => $movieSessionsTable->find()
                        ->select(['movie_id'])
                        ->where($sessionConditions),
                ])
                ->orderBy($orderField);

            $moviesRaw = $moviesQuery->all()->toList();

            // Session count per movie, in one grouped query. Sharon wants a
            // little badge ("12 sessions") on each card. The dedup step
            // below collapses chains by title, so the displayed count is
            // for the winning row's chain only - not the title's total
            // across chains. Good enough for v1; refactor if Sharon
            // complains. Falls back to 0 for any movie with no rows.
            $sessionCountByMovie = [];
            $movieIds = array_map(fn($m) => (int)$m->id, $moviesRaw);
            if (!empty($movieIds)) {
                $countRows = $movieSessionsTable->find()
                    ->select([
                        'movie_id',
                        'cnt' => $movieSessionsTable->find()->func()->count('id'),
                    ])
                    ->where(['movie_id IN' => $movieIds] + $sessionConditions)
                    ->groupBy(['movie_id'])
                    ->all();
                foreach ($countRows as $r) {
                    $sessionCountByMovie[(int)$r->movie_id] = (int)$r->cnt;
                }
            }

            $movies = [];
            foreach ($moviesRaw as $movie) {
                $rawPayload  = (string)($movie->raw_payload ?? '');
                $meta        = $this->extractMovieMeta($rawPayload);
                $payload     = json_decode($rawPayload, true);
                $movieGenres = is_array($payload)
                    ? array_column($payload['MovieGenres'] ?? [], 'Name')
                    : [];

                // Lenient filters - the previous strict in_array / intersect
                // dropped a chunk of legitimately bookable movies whose
                // metadata was thin. New contract: the filter only excludes
                // a movie when the movie HAS metadata that doesn't match.
                // No-metadata movies pass through. TMDB enrichment will close
                // that gap separately, but until it runs we shouldn't punish
                // movies for the scraper not having tagged them.
                if (!empty($ratingFilter)
                    && $meta['rating'] !== ''
                    && !in_array($meta['rating'], $ratingFilter, true)
                ) {
                    continue;
                }
                if (!empty($genreFilter)
                    && !empty($movieGenres)
                    && empty(array_intersect($genreFilter, $movieGenres))
                ) {
                    continue;
                }

                $poster = (new TmdbPosterService())->posterUrlOrPlaceholder(
                    (string)($movie->title ?? ''),
                    (string)($movie->poster_url ?? '')
                );
                $movies[] = [
                    'slug'          => (string)$movie->slug,
                    'title'         => (string)$movie->title,
                    'poster'        => $poster,
                    'poster_alt'    => 'Poster for ' . (string)$movie->title,
                    'rating'        => $meta['rating'],
                    'runtime'       => $meta['runtime'],
                    'release_year'  => !empty($movie->release_year) ? (string)$movie->release_year : '',
                    'session_count' => $sessionCountByMovie[(int)$movie->id] ?? 0,
                ];
            }

            $states = [];
            foreach ($cinemaSourcesTable->find()
                ->select(['state_code'])
                ->where(['state_code IS NOT NULL', 'state_code !=' => ''])
                ->distinct(['state_code'])
                ->orderBy(['state_code' => 'ASC'])
                ->all() as $row) {
                $states[] = $row->state_code;
            }

            $cinemasList = $cinemaSourcesTable->find('list', keyField: 'id', valueField: 'cinema_name')
                ->where(['is_active' => true])
                ->orderBy(['cinema_name' => 'ASC'])
                ->toArray();

            $dateOptions = [];
            foreach ($movieSessionsTable->find()
                ->select(['session_date'])
                ->where(['session_date >=' => $today])
                ->distinct(['session_date'])
                ->orderBy(['session_date' => 'ASC'])
                ->limit(7)
                ->all() as $row) {
                $d = $row->session_date->format('Y-m-d');
                if ($d === $today) {
                    $dateOptions[$d] = 'Today';
                } elseif ($d === date('Y-m-d', strtotime('+1 day'))) {
                    $dateOptions[$d] = 'Tomorrow';
                } else {
                    $dateOptions[$d] = (new \DateTime($d))->format('D, j M');
                }
            }

            // Dedupe by title across chains. The schema treats
            // (source_chain, slug) as unique so the same movie gets a row
            // per chain that screens it. For the public listing we collapse
            // those into one "winner" - the row with the richest scraped
            // metadata. Chain-filtered queries skip this since each chain
            // has at most one row per title already.
            //
            // See memory: movies_data_debt.md.
            $chainFilterActive = !empty($chainFilter);
            if (!$chainFilterActive && !empty($movies)) {
                $score = function (array $m): int {
                    $s = 0;
                    $poster = (string)($m['poster'] ?? '');
                    if ($poster !== '' && !str_contains($poster, 'placeholder')) $s += 5;
                    if (!empty($m['rating'])) $s += 2;
                    if (!empty($m['runtime'])) $s += 2;
                    if (!empty($m['release_year'])) $s += 1;
                    return $s;
                };
                $byTitle = [];
                foreach ($movies as $m) {
                    $key = strtolower(trim((string)($m['title'] ?? '')));
                    if ($key === '') continue;
                    if (!isset($byTitle[$key]) || $score($m) > $score($byTitle[$key])) {
                        $byTitle[$key] = $m;
                    }
                }
                $movies = array_values($byTitle);
                // Re-sort by title to keep the grid alphabetical after the
                // de-duplication may have shuffled positions.
                usort($movies, fn($a, $b) => strcasecmp(
                    (string)($a['title'] ?? ''),
                    (string)($b['title'] ?? '')
                ));
            }

            // Optional ?limit=N for compact embeds (homepage now-showing).
            $limit = (int)$this->request->getQuery('limit', 0);
            if ($limit > 0) {
                $movies = array_slice($movies, 0, $limit);
            }

            $this->set(compact(
                'movies', 'states', 'cinemasList', 'dateOptions',
                'q', 'sort',
                'ratingFilter', 'genreFilter', 'captionFilter',
                'dateFilter', 'stateFilter', 'cinemaFilter', 'chainFilter'
            ));
        } catch (\Throwable $e) {
            \Cake\Log\Log::error($e->getMessage());
            $this->set('movies', []);
            $this->set('states', []);
            $this->set('cinemasList', []);
            $this->set('dateOptions', []);
            $this->set('q', '');
            $this->set('sort', 'alpha');
            $this->set('ratingFilter', []);
            $this->set('genreFilter', []);
            $this->set('captionFilter', []);
            $this->set('dateFilter', '');
            $this->set('stateFilter', '');
            $this->set('cinemaFilter', []);
            $this->set('chainFilter', []);
        }
    }

    public function view(string $slug): void
    {
        $movie = $this->getMovieFromDatabase($slug);

        if ($movie === null) {
            throw new NotFoundException('Movie not found.');
        }

        // Read filter params
        $dateFilter    = trim((string)$this->request->getQuery('date', ''));
        $cinemaFilter  = trim((string)$this->request->getQuery('cinema', ''));
        $stateFilter   = trim((string)$this->request->getQuery('state', ''));
        $accessFilter  = $this->request->getQuery('accessibility', []);
        if (!is_array($accessFilter)) { $accessFilter = [$accessFilter]; }
        $accessFilter  = array_values(array_filter($accessFilter));

        $upcomingSessions = $this->getUpcomingSessionsForMovie((int)$movie['id'], 200, [
            'date'          => $dateFilter,
            'cinema_id'     => $cinemaFilter,
            'state'         => $stateFilter,
            'accessibility' => $accessFilter,
        ]);

        // Build sidebar data: distinct dates from all sessions for this movie
        $allSessions = $dateFilter === '' && $cinemaFilter === '' && $stateFilter === '' && $accessFilter === []
            ? $upcomingSessions
            : $this->getUpcomingSessionsForMovie((int)$movie['id'], 200);

        $dateOptions = [];
        foreach ($allSessions as $s) {
            $d = $s['session_date'];
            if (!isset($dateOptions[$d])) {
                $dateOptions[$d] = $s['date'];
            }
        }

        // Cinemas list for this movie
        try {
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');
            $cinemaIds = array_unique(array_column($allSessions, 'cinema_source_id'));
            $cinemasList = [];
            if (!empty($cinemaIds)) {
                $rows = $cinemaSourcesTable->find()
                    ->where(['id IN' => $cinemaIds])
                    ->orderBy(['cinema_name' => 'ASC'])
                    ->all();
                foreach ($rows as $row) {
                    $cinemasList[(int)$row->id] = (string)$row->cinema_name;
                }
            }

            $states = [];
            foreach ($cinemaSourcesTable->find()
                ->select(['state_code'])
                ->where(['id IN' => $cinemaIds, 'state_code IS NOT NULL', 'state_code !=' => ''])
                ->distinct(['state_code'])
                ->orderBy(['state_code' => 'ASC'])
                ->all() as $row) {
                $states[] = $row->state_code;
            }
        } catch (\Throwable) {
            $cinemasList = [];
            $states      = [];
        }

        $this->set(compact(
            'movie',
            'upcomingSessions',
            'dateOptions',
            'cinemasList',
            'states',
            'dateFilter',
            'cinemaFilter',
            'stateFilter',
            'accessFilter'
        ));
    }

    /**
     * Read-only poster lookup for a movie. Returns the stored poster_url
     * exactly as the latest scrape / TMDB-backfill saved it.
     *
     * This endpoint never contacts TMDB itself - that work happens at
     * scrape time via TmdbPosterService::resolveAndPersist() and via the
     * `bin/cake backfill_tmdb_posters` command. Doing it on every page
     * visit would expose the app to TMDB rate limits under load.
     *
     * Response shape:
     *   { "movie_id": 42,
     *     "title": "...",
     *     "poster_url": "https://..." | null,
     *     "has_poster": true | false,
     *     "placeholder_kind": "poster" | "festival" | "live_broadcast" | "missing" }
     *
     * placeholder_kind tells the UI which fallback graphic to render when
     * has_poster is false:
     *   - "festival"        - festival-circuit entry (e.g. "GER26 ..."); use
     *                         a festival placeholder if you have one
     *   - "live_broadcast"  - NT Live / Met Opera / etc.; broadcast graphic
     *   - "missing"         - regular movie that just hasn't been backfilled
     *                         yet; generic placeholder, will fix on next
     *                         `bin/cake backfill_tmdb_posters` run
     *   - "poster"          - movie has a usable poster, ignore placeholder
     */
    public function apiDetail(string $slug): \Cake\Http\Response
    {
        $movie = $this->getMovieFromDatabase($slug);
        if (!$movie) {
            return $this->response
                ->withType('application/json')
                ->withStatus(404)
                ->withStringBody(json_encode(['error' => 'Movie not found']));
        }

        // Whitelist what the WP shell needs. Skip raw_payload (huge,
        // chain-specific) and session details (those come from /sessions
        // filtered by ?movie=slug).
        $payload = [
            'id'           => $movie['id'] ?? null,
            'title'        => $movie['title'] ?? '',
            'slug'         => $movie['slug'] ?? '',
            // For relative placeholder paths (posters/...), build an
            // absolute URL from the current request (so the WP iframe loads
            // them from the public host, not Cake's internal fullBaseUrl).
            'poster_url'   => (function($p, $req){
                if (!$p) return '';
                if (preg_match('#^https?://#', $p)) return $p;
                $uri = $req->getUri();
                $host = $req->getHeaderLine('X-Forwarded-Host') ?: $uri->getHost();
                $scheme = $req->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();
                return $scheme . '://' . $host . '/img/' . ltrim($p, '/');
            })($movie['poster'] ?? '', $this->request),
            'rating'       => $movie['rating'] ?? '',
            'runtime_min'  => $movie['runtime'] ?? '',
            'release_year' => $movie['release_year'] ?? '',
            'description'  => $movie['synopsis'] ?? $movie['summary'] ?? '',
            'director'     => $movie['director'] ?? '',
            'stars'        => $movie['main_cast'] ?? $movie['stars'] ?? '',
            'genres'       => $movie['genres'] ?? [],
            'language'     => $movie['language'] ?? '',
            'trailer_url'  => $movie['trailer_url'] ?? '',
            // is_saved: true if the logged-in user has this movie in
            // their saved list. Lets the WP detail page show "Saved"
            // instead of "Save to my movies" on revisit.
            'is_saved'     => (function ($mid) {
                $auth = $this->request->getSession()->read('Auth.user');
                if (empty($auth['id']) || !$mid) return false;
                return FactoryLocator::get('Table')->get('UserSavedMovies')
                    ->exists(['user_id' => (int)$auth['id'], 'movie_id' => (int)$mid]);
            })($movie['id'] ?? 0),
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($payload, JSON_UNESCAPED_SLASHES));
    }

    public function poster(int $id): void
    {
        $this->request->allowMethod(['get']);

        $movies = FactoryLocator::get('Table')->get('Movies');
        $movie = $movies->find()->where(['id' => $id])->first();

        if ($movie === null) {
            throw new NotFoundException('Movie not found.');
        }

        $service = new TmdbPosterService();
        $existing = (string)($movie->poster_url ?? '');
        $hasPoster = $service->posterLooksUsable($existing);
        $title = (string)$movie->title;

        $payload = [
            'movie_id' => (int)$movie->id,
            'title' => $title,
            'poster_url' => $hasPoster ? $existing : null,
            'has_poster' => $hasPoster,
            'placeholder_kind' => $service->placeholderKindFor($title, $existing),
        ];

        $this->viewBuilder()->setClassName('Json');
        $this->set('payload', $payload);
        $this->viewBuilder()->setOption('serialize', 'payload');
    }
}
