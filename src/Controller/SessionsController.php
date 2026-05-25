<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\TmdbPosterService;
use Cake\Datasource\FactoryLocator;

class SessionsController extends AppController
{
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

    /** Map a caption_type string to a short badge label. */
    private function captionBadge(string $captionType): string
    {
        $type = strtolower(trim($captionType));
        if (str_contains($type, 'open')) {
            return 'OC';
        }
        if (str_contains($type, 'closed')) {
            return 'CC';
        }
        if (str_contains($type, 'audio')) {
            return 'AD';
        }
        // Both legacy "Sign Language" rows and the new "Sensory Screening"
        // scraper output land on SS. Sharon never used the SL badge; SS is
        // what she actually wants displayed.
        if (str_contains($type, 'sensory') || str_contains($type, 'sign')) {
            return 'SS';
        }
        if (str_contains($type, 'vmax')) {
            return 'VMAX';
        }
        if (str_contains($type, 'subtitle')) {
            return 'SUB';
        }
        return strtoupper(substr($captionType, 0, 3));
    }

    /** Badge CSS class for a caption abbreviation. */
    private function captionBadgeClass(string $abbr): string
    {
        return match($abbr) {
            'OC'   => 'ca-badge ca-badge-oc',
            'CC'   => 'ca-badge ca-badge-cc',
            'AD'   => 'ca-badge ca-badge-ad',
            'SS'   => 'ca-badge ca-badge-ss',
            'VMAX' => 'ca-badge ca-badge-vmax',
            'SUB'  => 'ca-badge ca-badge-sub',
            default => 'ca-badge ca-badge-default',
        };
    }

    public function index(): void
    {
        // 2000+ session pages (tomorrow at all chains) overflow the 128M
        // default. PhpSpreadsheet sets the precedent on the import side;
        // this is the read-side equivalent.
        ini_set('memory_limit', '512M');
        set_time_limit(120);
        try {
            $movieSessionsTable  = FactoryLocator::get('Table')->get('MovieSessions');
            $moviesTable         = FactoryLocator::get('Table')->get('Movies');
            $cinemaSourcesTable  = FactoryLocator::get('Table')->get('CinemaSources');

            $today        = date('Y-m-d');
            $now          = date('Y-m-d H:i:s');

            $q             = trim((string)$this->request->getQuery('q'));
            $stateFilter   = trim((string)$this->request->getQuery('state'));

            // chain + cinema accept BOTH legacy scalars (?chain=Hoyts) and
            // the new #14 multi-select arrays (?chain[]=Hoyts&chain[]=Event).
            // Helper folds either into a clean list of non-empty strings.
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

            // Accessibility filter has a three-state contract:
            //   - param absent from URL → fresh visit, default to ['Open Captions']
            //   - param present, non-empty → use as filter
            //   - param present, empty (form submitted with everything unticked)
            //     → return zero results UNLESS the request is already narrowed
            //     by ?movie= or ?cinema=, in which case "empty = any caption"
            //     (movie/cinema detail iframes should show every session for
            //     that thing regardless of caption).
            // The sidebar template emits a hidden <input name="accessibility[]" value="">
            // so a form submission with no ticks still arrives as an empty
            // array rather than vanishing from the URL.
            $rawAccessibility    = $this->request->getQuery('accessibility');
            $accessibilityInUrl  = $rawAccessibility !== null;
            $captionFilter       = [];
            if (is_array($rawAccessibility)) {
                $captionFilter = array_values(array_filter($rawAccessibility, fn($v) => is_string($v) && $v !== ''));
            } elseif (is_string($rawAccessibility) && $rawAccessibility !== '') {
                $captionFilter = [$rawAccessibility];
            }
            // The OC default ONLY applies to the main browse view. Movie /
            // cinema detail iframes never send accessibility params and need
            // to see all caption types - defaulting them to OC-only is the
            // same UX bug as the empty-zero rule applied without the
            // narrowing escape hatch.
            $hasNarrowingHint = trim((string)$this->request->getQuery('movie')) !== ''
                              || !empty($cinemaFilter);
            if (!$accessibilityInUrl && !$hasNarrowingHint) {
                $captionFilter = ['Open Captions'];
            }

            // Date selection - default to today (or first available date)
            $dateFilter = trim((string)$this->request->getQuery('date'));
            if ($dateFilter === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
                $dateFilter = $today;
            }

            // Build 7-day date tab list
            $dateOptions = [];
            $datesQuery = $movieSessionsTable->find()
                ->select(['session_date'])
                ->where(['session_date >=' => $today])
                ->distinct(['session_date'])
                ->orderBy(['session_date' => 'ASC'])
                ->limit(7)
                ->all();
            foreach ($datesQuery as $row) {
                $d       = $row->session_date;
                $dateStr = $d->format('Y-m-d');
                if ($dateStr === $today) {
                    $dateOptions[$dateStr] = 'Today';
                } elseif ($dateStr === date('Y-m-d', strtotime('+1 day'))) {
                    $dateOptions[$dateStr] = 'Tomorrow';
                } else {
                    $dateOptions[$dateStr] = (new \DateTime($dateStr))->format('D, j M');
                }
            }

            // If dateFilter is not in the available options, fall back to first available
            if (!isset($dateOptions[$dateFilter]) && !empty($dateOptions)) {
                $dateFilter = array_key_first($dateOptions);
            }

            // "Upcoming" mode: skip the per-date filter and just take the
            // next N sessions chronologically. Used by the homepage strip,
            // and auto-enabled for the movie / cinema detail iframes
            // (?movie=slug or ?cinema=id) when no explicit date was
            // requested - those embed /sessions and the user expects "all
            // sessions for this thing", not "sessions for this thing
            // today only". Without this, niche titles with sessions only
            // on Wed+Sat showed "no sessions found" even though the
            // movie-card badge promised 4 sessions. Explicit ?date= still
            // wins, so date tabs continue to work for users browsing by
            // cinema in the sidebar.
            $dateInUrl    = trim((string)$this->request->getQuery('date')) !== '';
            $narrowingSet = trim((string)$this->request->getQuery('movie')) !== ''
                          || !empty($cinemaFilter);
            $upcomingMode = $this->request->getQuery('upcoming') === '1'
                          || (!$dateInUrl && $narrowingSet);
            $dateFrom = trim((string)$this->request->getQuery('date_from'));
            $dateTo   = trim((string)$this->request->getQuery('date_to'));
            $rangeMode = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)
                && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo);

            $sessionConditions = [];
            if ($rangeMode) {
                $sessionConditions['session_date >='] = $dateFrom;
                $sessionConditions['session_date <='] = $dateTo;
                $sessionConditions['session_start >='] = $now;
            } elseif ($upcomingMode) {
                $sessionConditions['session_start >='] = $now;
            } else {
                $sessionConditions['session_date'] = $dateFilter;
                if ($dateFilter === $today) {
                    $sessionConditions['session_start >='] = $now;
                }
            }

            if (!empty($captionFilter)) {
                $captionOr = [];
                foreach (array_filter($captionFilter) as $c) {
                    $captionOr[] = ['caption_type LIKE' => '%' . $c . '%'];
                }
                if (!empty($captionOr)) {
                    $sessionConditions[] = ['OR' => $captionOr];
                }
            }

            $cinemaConditions = ['is_active' => true];
            if ($stateFilter !== '') {
                $cinemaConditions['state_code'] = $stateFilter;
            }
            if (!empty($cinemaFilter)) {
                $cinemaConditions['id IN'] = $cinemaFilter;
            }
            if (!empty($chainFilter)) {
                $cinemaConditions['chain IN'] = $chainFilter;
            }
            // cinema_q comes from the hero "Cinema name or postcode" input
            // (split from the single search bar per client meeting). Match
            // against cinema_name / address / chain LIKE, and treat a
            // 4-digit string as a postcode lookup (same logic as
            // CinemasController::index).
            $cinemaQ = trim((string)$this->request->getQuery('cinema_q'));
            if ($cinemaQ !== '') {
                $orConds = [
                    'cinema_name LIKE' => '%' . $cinemaQ . '%',
                    'address LIKE'     => '%' . $cinemaQ . '%',
                    'cinema LIKE'      => '%' . $cinemaQ . '%',
                ];
                if (preg_match('/^\d{4}$/', $cinemaQ)) {
                    $orConds['postcode'] = $cinemaQ;
                }
                $cinemaConditions['OR'] = $orConds;
            }
            // Materialise the cinema ID list rather than passing a Cake
            // subquery. The subquery path makes MySQL re-evaluate the cinema
            // filter per outer row (or something equally cursed) - measured
            // 6.0s vs 0.02s on the same WHERE clause with LIMIT 20. The
            // extra round-trip is 152 rows; negligible.
            $cinemaIds = $cinemaSourcesTable->find()
                ->select(['id'])
                ->where($cinemaConditions)
                ->all()
                ->extract('id')
                ->toList();
            $sessionConditions['cinema_source_id IN'] = $cinemaIds;

            // Movie filter (search by title OR exact slug match for /movie-detail iframe)
            $movieConditions = [];
            if ($q !== '') {
                $movieConditions['title LIKE'] = '%' . $q . '%';
            }
            $movieSlugFilter = trim((string)$this->request->getQuery('movie'));
            if ($movieSlugFilter !== '') {
                // Resolve slug → title so we collect sessions across every
                // chain row for the same movie (Event/Hoyts/Village all
                // get their own row per movie, see movies_data_debt).
                $movieRow = $moviesTable->find()->where(['slug' => $movieSlugFilter])->first();
                if ($movieRow) {
                    $movieConditions['title'] = $movieRow->title;
                }
            }

            // Honour the empty-accessibility = empty-results contract: user
            // ticked nothing in the sidebar, so they want nothing back. The
            // movie/cinema detail iframes never send accessibility params, so
            // they're exempt - empty there means "any caption".
            $hasNarrowingFilter = $movieSlugFilter !== '' || !empty($cinemaFilter);

            // Per client (May 2026): every /sessions/ embed (bare landing,
            // home search redirect, movie-detail iframe) must wait for a
            // cinema selection before showing rows. Single condition - if
            // no cinema is chosen, prompt; otherwise filter normally (movie
            // slug + other filters intersect on top). The movie-detail page
            // gets the same Specific cinema dropdown so the user can pick
            // there without leaving the page.
            $awaitCinema = empty($cinemaFilter);
            if ($awaitCinema) {
                $this->set(compact('awaitCinema'));
                $this->set([
                    'sessionGroups'    => [],
                    'dateOptions'      => [],
                    'dateFilter'       => $today,
                    'states'           => [],
                    'cinemasList'      => [],
                    'q'                => $q ?? '',
                    'stateFilter'      => $stateFilter ?? '',
                    'cinemaFilter'     => [],
                    'chainFilter'      => $chainFilter ?? [],
                    'captionFilter'    => $captionFilter ?? [],
                    'hasMore'          => false,
                    'currentPage'      => 1,
                    'perPage'          => 0,
                    'totalMoviesAll'   => 0,
                    'totalSessionsAll' => 0,
                ]);
                $this->set('embedResultCount', 0);
                return;
            }

            // Decide pagination mode up front because the new two-pass query
            // path (paginated) needs to know perPage/page before fetching
            // anything. The single-query path (movie detail, homepage strip,
            // range/upcoming) still grabs everything in one shot.
            $explicitLimit = (int)$this->request->getQuery('limit', 0);
            $paginationOff = $explicitLimit > 0
                || !empty($upcomingMode)
                || !empty($rangeMode)
                || $movieSlugFilter !== '';
            $perPage      = max(1, min(50, (int)$this->request->getQuery('per_page', 10)));
            $currentPage  = max(1, (int)$this->request->getQuery('page', 1));
            $hasMore      = false;
            $paginatedMovieIds = null;

            if ($accessibilityInUrl && $captionFilter === [] && !$hasNarrowingFilter) {
                $sessions = [];
            } elseif (!$paginationOff) {
                // Two-pass query for paginated requests. Pass 1 picks just
                // the movie IDs that should appear on this page (cheap -
                // grouped by movie_id, indexed by session_date). Pass 2
                // fetches sessions only for those movies. The old "load
                // 1656 session rows, then pick 10 movies" approach burns
                // ~8 seconds on the HDD; this approach is sub-second
                // because we hydrate at most ~10 movies' worth of slots.
                $movieIdQ = $movieSessionsTable->find()
                    ->select([
                        'movie_id' => 'MovieSessions.movie_id',
                        'best_rank' => "MIN(CASE
                            WHEN MovieSessions.caption_type LIKE '%Open Captions%' THEN 0
                            WHEN MovieSessions.caption_type LIKE '%Subtitle%' THEN 1
                            WHEN MovieSessions.caption_type LIKE '%Closed Captions%' THEN 2
                            ELSE 3 END)",
                        'movie_title' => 'Movies.title',
                    ])
                    ->innerJoinWith('Movies')
                    ->where($sessionConditions)
                    ->where(empty($movieConditions)
                        ? []
                        : ['MovieSessions.movie_id IN' => $moviesTable->find()->select(['id'])->where($movieConditions)])
                    ->groupBy(['MovieSessions.movie_id', 'Movies.title'])
                    ->orderBy([
                        'best_rank'    => 'ASC',
                        'Movies.title' => ((string)$this->request->getQuery('sort', 'alpha')) === 'alpha-desc' ? 'DESC' : 'ASC',
                    ])
                    ->limit($perPage + 1)
                    ->offset(($currentPage - 1) * $perPage)
                    ->disableHydration();

                $pickRows = $movieIdQ->all()->toList();
                $hasMore  = count($pickRows) > $perPage;
                $paginatedMovieIds = array_slice(array_column($pickRows, 'movie_id'), 0, $perPage);

                // Real totals - the toolbar wants "Showing 10 of 32 movies
                // with 1247 sessions in total", not "10 movies with the
                // 800 sessions on this page". Two cheap aggregate queries
                // share the same WHERE clause as Pass 1.
                $totalMoviesAll = $movieSessionsTable->find()
                    ->select(['c' => $movieSessionsTable->find()->func()->count('DISTINCT MovieSessions.movie_id')])
                    ->innerJoinWith('Movies')
                    ->where($sessionConditions)
                    ->where(empty($movieConditions)
                        ? []
                        : ['MovieSessions.movie_id IN' => $moviesTable->find()->select(['id'])->where($movieConditions)
                            ->all()->extract('id')->toList()])
                    ->disableHydration()
                    ->first();
                $totalMoviesAll = (int)($totalMoviesAll['c'] ?? 0);

                $totalSessionsAll = $movieSessionsTable->find()
                    ->select(['c' => $movieSessionsTable->find()->func()->count('*')])
                    ->where($sessionConditions)
                    ->where(empty($movieConditions)
                        ? []
                        : ['MovieSessions.movie_id IN' => $moviesTable->find()->select(['id'])->where($movieConditions)
                            ->all()->extract('id')->toList()])
                    ->disableHydration()
                    ->first();
                $totalSessionsAll = (int)($totalSessionsAll['c'] ?? 0);

                if ($paginatedMovieIds === []) {
                    $sessions = [];
                } else {
                    // Force the 'select' contain strategy. Cake's default
                    // for belongsTo is INNER JOIN - which for ~800 sessions
                    // duplicates the wide movies.raw_payload column on every
                    // row and ends up 4× slower than running a separate
                    // SELECT for the ~10 distinct movies. We hit a 5.7s vs
                    // 1.3s ratio on the HDD datastore.
                    $sessions = $movieSessionsTable->find()
                        ->contain([
                            'Movies'         => ['strategy' => 'select'],
                            'CinemaSources'  => ['strategy' => 'select'],
                        ])
                        ->where($sessionConditions)
                        ->where(['MovieSessions.movie_id IN' => $paginatedMovieIds])
                        ->orderByAsc('session_start')
                        ->all()->toList();
                }
            } else {
                $sessionLimit = $explicitLimit;
                // Range / upcoming queries can pull thousands of sessions; cap
                // unless a smaller explicit limit was set.
                if (($rangeMode || $upcomingMode) && $sessionLimit === 0) {
                    $sessionLimit = 500;
                }
                $sessionQuery = $movieSessionsTable->find()
                    ->contain([
                        'Movies'        => ['strategy' => 'select'],
                        'CinemaSources' => ['strategy' => 'select'],
                    ])
                    ->where($sessionConditions)
                    ->where(
                        empty($movieConditions)
                            ? []
                            : ['movie_id IN' => $moviesTable->find()->select(['id'])->where($movieConditions)]
                    )
                    ->orderByAsc('session_start');
                if ($sessionLimit > 0) {
                    $sessionQuery = $sessionQuery->limit($sessionLimit);
                }
                $sessions = $sessionQuery->all()->toList();
            }

            // Caption priority sort done in PHP. Cake's expression engine
            // mangles `%` wildcards in raw LIKE expressions when we try to
            // do it in SQL. OC -> 0, Subtitled / English Subtitles -> 1,
            // Closed Captions -> 2, everything else -> 3. Within the same
            // caption tier, session_start ascending.
            $captionRank = function (string $c): int {
                if (stripos($c, 'Open Captions') !== false) return 0;
                if (stripos($c, 'English Subtitle') !== false || stripos($c, 'Subtitle') !== false) return 1;
                if (stripos($c, 'Closed Captions') !== false) return 2;
                return 3;
            };
            usort($sessions, function ($a, $b) use ($captionRank) {
                $ra = $captionRank((string)$a->caption_type);
                $rb = $captionRank((string)$b->caption_type);
                if ($ra !== $rb) return $ra <=> $rb;
                return strcmp((string)$a->session_start, (string)$b->session_start);
            });

            // Group: movie_id → cinema_source_id → [sessions]
            $grouped = [];
            foreach ($sessions as $session) {
                $movieId  = (int)$session->movie_id;
                $cinemaId = (int)$session->cinema_source_id;
                if (!isset($grouped[$movieId])) {
                    $grouped[$movieId] = [
                        'movie'   => $session->movie,
                        'cinemas' => [],
                    ];
                }
                if (!isset($grouped[$movieId]['cinemas'][$cinemaId])) {
                    $grouped[$movieId]['cinemas'][$cinemaId] = [
                        'cinema'   => $session->cinema_source,
                        'sessions' => [],
                    ];
                }
                $grouped[$movieId]['cinemas'][$cinemaId]['sessions'][] = $session;
            }

            // Build display structure
            $sessionGroups = [];
            $posterService = new TmdbPosterService();

            foreach ($grouped as $movieId => $group) {
                $movie = $group['movie'];
                $meta  = $this->extractMovieMeta((string)($movie->raw_payload ?? ''));
                $poster = $posterService->posterUrlOrPlaceholder(
                    (string)($movie->title ?? ''),
                    (string)($movie->poster_url ?? '')
                );

                $cinemaBlocks = [];
                foreach ($group['cinemas'] as $cinemaId => $cGroup) {
                    $cinema  = $cGroup['cinema'];
                    $address = (string)($cinema->address ?? '');
                    $state   = (string)($cinema->state_code ?? '');
                    // The scraped address already ends with the state code
                    // (and usually the postcode) for every chain we track,
                    // so the old implode produced "..., VIC, 3122, VIC".
                    // Fall back to state_code only when the address is blank.
                    $location = trim($address) !== '' ? trim($address) : $state;

                    $slots = [];
                    $today    = date('Y-m-d');
                    $tomorrow = date('Y-m-d', strtotime('+1 day'));
                    foreach ($cGroup['sessions'] as $sess) {
                        $abbr      = $this->captionBadge((string)$sess->caption_type);
                        $badgeClass = $this->captionBadgeClass($abbr);
                        $sd = $sess->session_start ? $sess->session_start->format('Y-m-d') : '';
                        // Human date label so the card reads naturally
                        // ("Today", "Tomorrow", "Fri 16 May") rather than
                        // the raw ISO string.
                        $dateLabel = $sd === $today ? 'Today'
                            : ($sd === $tomorrow ? 'Tomorrow'
                                : ($sess->session_start ? $sess->session_start->format('D j M') : ''));
                        $slots[] = [
                            'time'         => (string)($sess->session_time_display ?? $sess->session_start->format('g:i A')),
                            'caption'      => (string)$sess->caption_type,
                            'abbr'         => $abbr,
                            'badge_class'  => $badgeClass,
                            'booking_url'  => (string)($sess->booking_url ?? ''),
                            'session_date' => $sd,
                            'date_label'   => $dateLabel,
                        ];
                    }

                    $cinemaBlocks[] = [
                        'name'     => (string)($cinema->cinema_name ?? 'Unknown Cinema'),
                        'location' => $location,
                        'slots'    => $slots,
                    ];
                }

                $sessionGroups[] = [
                    'movie_id'    => $movieId,
                    'title'       => (string)($movie->title ?? ''),
                    'slug'        => (string)($movie->slug ?? ''),
                    'poster'      => $poster,
                    'rating'      => $meta['rating'],
                    'runtime'     => $meta['runtime'],
                    'release_year'=> !empty($movie->release_year) ? (string)$movie->release_year : '',
                    'cinemas'     => $cinemaBlocks,
                ];
            }

            // Movie-level sort. Primary key is the BEST caption rank
            // present anywhere in the movie's slots (so a movie with at
            // least one OC session ranks ahead of a movie with only
            // subtitled, even if the OC is on a less-prominent cinema).
            // Secondary key is title alpha (or alpha-desc on ?sort=).
            $sort = (string)$this->request->getQuery('sort', 'alpha');
            $bestRankFor = function (array $group) use ($captionRank): int {
                $best = 3;
                foreach ($group['cinemas'] as $cb) {
                    foreach ($cb['slots'] as $slot) {
                        $r = $captionRank((string)($slot['caption'] ?? ''));
                        if ($r < $best) $best = $r;
                        if ($best === 0) return 0;
                    }
                }
                return $best;
            };
            usort($sessionGroups, function ($a, $b) use ($sort, $bestRankFor) {
                $ra = $bestRankFor($a);
                $rb = $bestRankFor($b);
                if ($ra !== $rb) return $ra <=> $rb;
                $cmp = strcasecmp((string)$a['title'], (string)$b['title']);
                return $sort === 'alpha-desc' ? -$cmp : $cmp;
            });

            // Re-order $sessionGroups to match the two-pass query's chosen
            // order. The PHP usort above is correct in isolation, but the
            // SQL pass-1 already gave us the canonical movie ordering;
            // re-sorting in PHP is harmless when the data matches, but
            // explicit reordering protects against any subtle divergence
            // (e.g. NULL handling between the SQL CASE and the PHP rank).
            if (is_array($paginatedMovieIds) && !empty($paginatedMovieIds)) {
                $order = array_flip($paginatedMovieIds);
                usort($sessionGroups, fn($a, $b) =>
                    ($order[$a['movie_id']] ?? PHP_INT_MAX) <=> ($order[$b['movie_id']] ?? PHP_INT_MAX)
                );
            }
            // Non-paginated paths (movie iframe, range, upcoming) didn't
            // run the totals queries above - fall back to the current
            // page's data since they always return everything anyway.
            $totalMoviesAll   = $totalMoviesAll   ?? count($sessionGroups);
            $totalSessionsAll = $totalSessionsAll ?? array_sum(array_map(
                fn($g) => array_sum(array_map(fn($c) => count($c['slots']), $g['cinemas'])),
                $sessionGroups
            ));

            // States + cinemas for sidebar filters
            $states = [];
            foreach ($cinemaSourcesTable->find()
                ->select(['state_code'])
                ->where(['state_code IS NOT NULL', 'state_code !=' => '', 'is_active' => true])
                ->distinct(['state_code'])
                ->orderBy(['state_code' => 'ASC'])
                ->all() as $row) {
                $states[] = $row->state_code;
            }

            $cinemasList = $cinemaSourcesTable->find('list', keyField: 'id', valueField: 'cinema_name')
                ->where(['is_active' => true])
                ->orderBy(['cinema_name' => 'ASC'])
                ->toArray();

            $this->set(compact(
                'sessionGroups',
                'dateOptions',
                'dateFilter',
                'states',
                'cinemasList',
                'q',
                'stateFilter',
                'cinemaFilter',
                'chainFilter',
                'captionFilter',
                'hasMore',
                'currentPage',
                'perPage',
                'totalMoviesAll',
                'totalSessionsAll'
            ));
        } catch (\Throwable $e) {
            \Cake\Log\Log::error($e->getMessage());
            $this->set('sessionGroups', []);
            $this->set('dateOptions', []);
            $this->set('dateFilter', date('Y-m-d'));
            $this->set('states', []);
            $this->set('cinemasList', []);
            $this->set('q', '');
            $this->set('stateFilter', '');
            $this->set('cinemaFilter', '');
            $this->set('captionFilter', []);
            $this->set('hasMore', false);
            $this->set('currentPage', 1);
            $this->set('perPage', 10);
            $this->set('totalMoviesAll', 0);
            $this->set('totalSessionsAll', 0);
        }
    }
}
