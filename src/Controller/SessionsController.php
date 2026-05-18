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
            if (!$accessibilityInUrl) {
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
            // next N sessions chronologically. Used by the homepage strip.
            $upcomingMode = $this->request->getQuery('upcoming') === '1';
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
            $cinemaIds = $cinemaSourcesTable->find()->select(['id'])->where($cinemaConditions);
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
            // they're exempt — empty there means "any caption".
            $hasNarrowingFilter = $movieSlugFilter !== '' || !empty($cinemaFilter);
            if ($accessibilityInUrl && $captionFilter === [] && !$hasNarrowingFilter) {
                $sessions = [];
            } else {
                $sessionLimit = (int)$this->request->getQuery('limit', 0);
                // Range / upcoming queries can pull thousands of sessions; cap
                // unless a smaller explicit limit was set.
                if (($rangeMode || $upcomingMode) && $sessionLimit === 0) {
                    $sessionLimit = 500;
                }
                $sessionQuery = $movieSessionsTable->find()
                    ->contain(['Movies', 'CinemaSources'])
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
                    $location = trim(implode(', ', array_filter([$address, $state])));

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
                'captionFilter'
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
        }
    }
}
