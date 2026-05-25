<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\FactoryLocator;
use Cake\Http\Response;

/**
 * JSON auth endpoints consumed by the WordPress shell.
 *
 * Cookie auth: login writes Auth.user into the PHP session, browser
 * keeps the PHPSESSID cookie scoped to this host (hearandsee.oogabooga.cloud).
 * Subsequent calls (with credentials: include) carry it.
 *
 * CSRF protection is disabled for /api/* via Application::middleware().
 * Origin is allowlisted in CorsMiddleware.
 */
class ApiController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->viewBuilder()->setClassName('Json');
    }

    public function beforeRender(\Cake\Event\EventInterface $event): void
    {
        // Skip the AppController layout-prep hook: it writes view vars
        // (savedMovieSlugs etc.) that pollute the JSON serialize set.
    }

    /**
     * Shared validation primitives used across /api/login, /api/register
     * and /api/forgot-password. Centralised so client + server agree on
     * what counts as valid.
     */
    private function validateEmail(string $email): ?string
    {
        if ($email === '')                                  return 'Email is required.';
        if (mb_strlen($email) > 255)                        return 'Email is too long.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))     return 'Enter a valid email address.';
        return null;
    }
    private function validatePassword(string $pwd): ?string
    {
        if ($pwd === '')                 return 'Password is required.';
        if (mb_strlen($pwd) < 8)         return 'Password must be at least 8 characters.';
        if (mb_strlen($pwd) > 200)       return 'Password is too long.';
        return null;
    }
    private function validateName(string $name): ?string
    {
        $name = trim($name);
        if ($name === '')                return 'Name is required.';
        if (mb_strlen($name) < 2)        return 'Name is too short.';
        if (mb_strlen($name) > 80)       return 'Name is too long.';
        return null;
    }

    public function login(): ?Response
    {
        if (!$this->request->is('post')) {
            return $this->json(405, ['ok' => false, 'error' => 'Method not allowed']);
        }

        $email    = trim((string)$this->request->getData('email', ''));
        $password = (string)$this->request->getData('password', '');

        if ($err = $this->validateEmail($email)) {
            return $this->json(400, ['ok' => false, 'error' => $err, 'field' => 'email']);
        }
        if ($err = $this->validatePassword($password)) {
            return $this->json(400, ['ok' => false, 'error' => $err, 'field' => 'password']);
        }

        // reCAPTCHA v2 - only enforced when secretKey is configured (the
        // verifier returns true on empty secret so dev envs still work).
        $rcToken = (string)$this->request->getData('recaptcha_token', '');
        if (!$this->verifyRecaptchaResponse($rcToken)) {
            return $this->json(400, ['ok' => false, 'error' => 'Please complete the reCAPTCHA.']);
        }

        $user = FactoryLocator::get('Table')->get('Users')
            ->find()->where(['email' => $email])->first();

        if (!$user || !password_verify($password, (string)$user->password)) {
            return $this->json(401, ['ok' => false, 'error' => 'Invalid email or password']);
        }

        // B2B applicants stay pending until an admin approves them.
        $status = (string)($user->status ?? 'active');
        if ($status === 'pending') {
            return $this->json(403, ['ok' => false, 'error' => "Your cinema application is being reviewed. We'll email you as soon as it's approved."]);
        }
        if ($status === 'rejected') {
            return $this->json(403, ['ok' => false, 'error' => 'This account is not active.']);
        }

        $role = (string)($user->role ?? 'user');
        $session = $this->request->getSession();
        $session->renew();
        $session->write('Auth.user', [
            'id'               => $user->id,
            'email'            => $user->email,
            'name'             => $user->name,
            'role'             => $role,
            'status'           => $status,
            'cinema_source_id' => $user->cinema_source_id ?? null,
            'created'          => $user->created,
        ]);
        // Single-session-per-account: stamp this session's id onto the
        // user row so any OTHER device that's already logged into this
        // account gets booted on its next /api/me call. Fixes the
        // concurrent-login race where the second login froze the UI
        // mid-state (header showed both "My account" AND "Sign in")
        // because two Cake sessions for the same Auth.user were
        // fighting over write order.
        FactoryLocator::get('Table')->get('Users')->updateAll(
            ['current_session_id' => $session->id()],
            ['id' => (int)$user->id]
        );

        $redirect = match ($role) {
            'admin'  => '/admin-dashboard/',
            'cinema' => '/b2b/',
            default  => '/dashboard/',
        };

        return $this->json(200, [
            'ok'       => true,
            'role'     => $role,
            'redirect' => $redirect,
            'name'     => $user->name,
        ]);
    }

    public function me(): ?Response
    {
        $session = $this->request->getSession();
        $auth    = $session->read('Auth.user');

        // Single-session enforcement (see login() for the writer side).
        // If a newer login on a different device has rotated the user's
        // current_session_id, this older session is now stale - destroy
        // it and report unauthenticated so hs-auth.js can swap the UI
        // back to the logged-out state without the user touching anything.
        if (!empty($auth['id'])) {
            $row = FactoryLocator::get('Table')->get('Users')->find()
                ->select(['current_session_id'])
                ->where(['id' => (int)$auth['id']])
                ->disableHydration()
                ->first();
            $stored = $row['current_session_id'] ?? null;
            if ($stored !== null && $stored !== '' && $stored !== $session->id()) {
                $session->destroy();
                $auth = null;
            }
        }

        $payload = empty($auth['id'])
            ? ['authenticated' => false]
            : [
                'authenticated' => true,
                'role'          => (string)($auth['role'] ?? 'user'),
                'email'         => (string)($auth['email'] ?? ''),
                'name'          => (string)($auth['name'] ?? ''),
            ];
        return $this->json(200, $payload);
    }

    public function register(): ?Response
    {
        if (!$this->request->is('post')) return $this->json(405, ['ok' => false, 'error' => 'POST required']);

        $name     = trim((string)$this->request->getData('name', ''));
        $email    = trim((string)$this->request->getData('email', ''));
        $password = (string)$this->request->getData('password', '');
        $rcToken  = (string)$this->request->getData('recaptcha_token', '');

        if ($err = $this->validateName($name))     return $this->json(400, ['ok' => false, 'error' => $err, 'field' => 'name']);
        if ($err = $this->validateEmail($email))   return $this->json(400, ['ok' => false, 'error' => $err, 'field' => 'email']);
        if ($err = $this->validatePassword($password)) return $this->json(400, ['ok' => false, 'error' => $err, 'field' => 'password']);

        if (!$this->verifyRecaptchaResponse($rcToken)) {
            return $this->json(400, ['ok' => false, 'error' => 'Please complete the reCAPTCHA.']);
        }

        $usersTable = FactoryLocator::get('Table')->get('Users');
        if ($usersTable->exists(['email' => $email])) {
            return $this->json(409, ['ok' => false, 'error' => 'An account with that email already exists.', 'field' => 'email']);
        }

        try {
            $user = $usersTable->newEntity([
                'name'     => $name,
                'email'    => $email,
                'password' => $password, // bcrypted in beforeSave
            ], ['validate' => true]);
            $user->set('role', 'user', ['guard' => false]);
            $usersTable->saveOrFail($user);
        } catch (\Throwable $e) {
            return $this->json(400, ['ok' => false, 'error' => $e->getMessage()]);
        }

        // Auto-login after register: customers go straight to their dashboard.
        $session = $this->request->getSession();
        $session->renew();
        $session->write('Auth.user', [
            'id'      => $user->id,
            'email'   => $user->email,
            'name'    => $user->name,
            'role'    => 'user',
            'created' => $user->created,
        ]);

        return $this->json(201, [
            'ok'       => true,
            'role'     => 'user',
            'redirect' => '/dashboard/',
            'name'     => $user->name,
        ]);
    }

    public function logout(): ?Response
    {
        if (!$this->request->is('post')) {
            return $this->json(405, ['ok' => false, 'error' => 'Method not allowed']);
        }
        $this->request->getSession()->destroy();
        return $this->json(200, ['ok' => true]);
    }

    public function stats(): ?Response
    {
        $ms = FactoryLocator::get('Table')->get('MovieSessions');
        $cs = FactoryLocator::get('Table')->get('CinemaSources');

        $today      = date('Y-m-d');
        $weekEnd    = date('Y-m-d', strtotime('+7 days'));
        $monthEnd   = date('Y-m-d', strtotime('+30 days'));

        $weekCount = $ms->find()
            ->where(['session_date >=' => $today, 'session_date <=' => $weekEnd])
            ->count();

        $todayCount = $ms->find()->where(['session_date' => $today])->count();

        // Count distinct movie titles (not movie ids), each chain has its
        // own row per title, so counting movie_id overcounts. See
        // movies_data_debt.md.
        $titlesQuery = $ms->find()
            ->innerJoinWith('Movies')
            ->where(['MovieSessions.session_date >=' => $today, 'MovieSessions.session_date <=' => $monthEnd])
            ->select(['title' => 'Movies.title'])
            ->distinct(['Movies.title'])
            ->disableHydration();
        $titlesCount = count($titlesQuery->toArray());

        $cinemasCount = $cs->find()->where(['is_active' => true])->count();

        return $this->json(200, [
            'sessions-this-week'  => $weekCount,
            'titles-now-showing'  => $titlesCount,
            'cinemas-tracked'     => $cinemasCount,
            'new-sessions-today'  => $todayCount,
        ]);
    }

    public function adminOverview(): ?Response
    {
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id']) || ($auth['role'] ?? '') !== 'admin') {
            return $this->json(403, ['error' => 'Admin only']);
        }

        $ms    = FactoryLocator::get('Table')->get('MovieSessions');
        $mov   = FactoryLocator::get('Table')->get('Movies');
        $cs    = FactoryLocator::get('Table')->get('CinemaSources');
        $users = FactoryLocator::get('Table')->get('Users');
        $now   = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        $totalSessions   = $ms->find()->count();
        $totalMovies     = $mov->find()->count();
        $totalCinemas    = $cs->find()->where(['is_active' => true])->count();
        $totalUsers      = $users->find()->count();
        $sessionsToday   = $ms->find()->where(['session_date' => $today])->count();
        $upcomingSession = $ms->find()
            ->select(['session_start'])
            ->where(['session_start >=' => $now])
            ->orderByAsc('session_start')
            ->first();
        $nextSessionAt = $upcomingSession && $upcomingSession->session_start
            ? $upcomingSession->session_start->format('D, j M, g:i A')
            : null;

        $recentMovies = [];
        foreach ($mov->find()
            ->select(['id', 'title', 'slug', 'release_year', 'poster_url'])
            ->orderByDesc('id')->limit(5)->disableHydration() as $r) {
            $recentMovies[] = $r;
        }

        $recentMembers = [];
        foreach ($users->find()
            ->select(['id', 'name', 'email', 'role', 'created'])
            ->orderByDesc('created')->limit(5)->disableHydration() as $r) {
            $c = $r['created'];
            $r['created'] = $c instanceof \DateTimeInterface ? $c->format('Y-m-d') : (string)$c;
            $recentMembers[] = $r;
        }

        return $this->json(200, [
            'total_sessions'  => $totalSessions,
            'total_movies'    => $totalMovies,
            'total_cinemas'   => $totalCinemas,
            'total_users'     => $totalUsers,
            'sessions_today'  => $sessionsToday,
            'next_session_at' => $nextSessionAt,
            'recent_movies'   => $recentMovies,
            'recent_members'  => $recentMembers,
        ]);
    }

    /**
     * POST /api/forgot-password  body: { email }
     * Public endpoint. Always returns 200 to avoid leaking which emails
     * are registered (account-enumeration defence). Sends a reset link
     * if the email matches a user.
     */
    public function forgotPassword(): ?Response
    {
        if (!$this->request->is('post')) return $this->json(405, ['error' => 'POST required']);

        $email = trim((string)$this->request->getData('email', ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(400, ['error' => 'Provide a valid email address.']);
        }

        $user = FactoryLocator::get('Table')->get('Users')
            ->find()->where(['email' => $email])->first();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $user->password_reset_token   = $token;
            $user->password_reset_expires = \Cake\I18n\DateTime::now()->addHours(1);
            FactoryLocator::get('Table')->get('Users')->saveOrFail($user);

            // Reset email link points at the WP /reset-password/ page on
            // the public host. App.publicUrl config wins; fall back to
            // X-Forwarded-Host (set by the Cloudflare tunnel) and finally
            // the request URI host. ?token= query param so we don't need
            // a WP rewrite rule.
            $publicUrl = (string)\Cake\Core\Configure::read('App.publicUrl', '');
            if ($publicUrl === '') {
                $req = $this->request;
                $uri = $req->getUri();
                $publicHost = $req->getHeaderLine('X-Forwarded-Host') ?: $uri->getHost();
                $publicScheme = $req->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();
                $publicUrl = $publicScheme . '://' . $publicHost;
            }
            $resetUrl = rtrim($publicUrl, '/') . '/reset-password/?token=' . urlencode($token);

            try {
                (new \App\Mailer\UserNotificationMailer('default'))->send('passwordReset', [$user, $resetUrl]);
            } catch (\Throwable $e) {
                // Silent: never surface to caller (no account enumeration).
            }
        }

        return $this->json(200, [
            'ok'      => true,
            'message' => "If that address is registered, we've sent a reset link. Don't see it? Check your spam folder.",
        ]);
    }

    public function customerDashboard(): ?Response
    {
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);

        $uid = (int)$auth['id'];
        $savedMovies   = FactoryLocator::get('Table')->get('UserSavedMovies');
        $savedCinemas  = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
        $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');

        $savedMovieIds = $savedMovies->find()->select(['movie_id'])
            ->where(['user_id' => $uid])->all()->extract('movie_id')->toList();

        $savedCinemaRows = $savedCinemas->find()
            ->contain(['CinemaSources'])
            ->where(['UserFavouriteCinemas.user_id' => $uid])
            ->orderByAsc('UserFavouriteCinemas.created')
            ->all();

        $cinemaList = [];
        $cinemaIds  = [];
        foreach ($savedCinemaRows as $r) {
            if (!empty($r->cinema_source)) {
                // Scraped address already ends with state code - skip the
                // " · STATE" tail or saved-cinema labels read "..., VIC · VIC".
                $loc = trim((string)$r->cinema_source->address);
                if ($loc === '') $loc = (string)$r->cinema_source->state_code;
                $cinemaList[] = [
                    'cinema_id' => (int)$r->cinema_source->id,
                    'name'      => (string)$r->cinema_source->cinema_name,
                    'location'  => $loc,
                ];
                $cinemaIds[] = (int)$r->cinema_source->id;
            }
        }

        // Per client (May 2026): only Open Captions + English Subtitles
        // are surfaced to customers. Same gate used by the dashboard
        // upcoming-sessions builder and saved-movies caption badges.
        $captionGate = [
            'OR' => [
                ['caption_type LIKE' => '%Open Captions%'],
                ['caption_type LIKE' => '%English Subtitles%'],
            ],
        ];
        $conds = ['session_start >=' => date('Y-m-d H:i:s')] + $captionGate;
        if ($cinemaIds) {
            $conds['cinema_source_id IN'] = $cinemaIds;
        }
        $rows = $movieSessions->find()
            ->contain(['Movies', 'CinemaSources'])
            ->where($conds)
            ->orderByAsc('session_start')
            ->limit(5)
            ->all();
        if (!$rows->count()) {
            $rows = $movieSessions->find()
                ->contain(['Movies', 'CinemaSources'])
                ->where(['session_start >=' => date('Y-m-d H:i:s')] + $captionGate)
                ->orderByAsc('session_start')
                ->limit(5)
                ->all();
        }

        $upcoming = [];
        $today    = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        foreach ($rows as $r) {
            $cap = strtolower((string)$r->caption_type);
            $badgeClass = 'hs-badge ' . (str_contains($cap, 'open')
                ? 'hs-badge--oc'
                : (str_contains($cap, 'closed') || str_contains($cap, 'subtitle')
                    ? 'hs-badge--sub'
                    : 'hs-badge--muted'));
            $start = $r->session_start;
            $startDate = $start ? $start->format('Y-m-d') : '';
            $dayLabel = $startDate === $today
                ? 'Today'
                : ($startDate === $tomorrow ? 'Tomorrow' : ($start ? $start->format('D, j M') : ''));
            // Resolve a usable poster URL via TmdbPosterService so a missing
            // / broken poster_url falls back to a kind-aware placeholder
            // instead of a blank tile.
            $posterUrl = '';
            try {
                $posterUrl = (new \App\Service\TmdbPosterService())
                    ->posterUrlOrPlaceholder(
                        (string)($r->movie->title ?? ''),
                        (string)($r->movie->poster_url ?? '')
                    );
            } catch (\Throwable $e) {
                $posterUrl = (string)($r->movie->poster_url ?? '');
            }
            $upcoming[] = [
                'movie_title'         => (string)($r->movie->title ?? ''),
                'movie_slug'          => (string)($r->movie->slug ?? ''),
                'poster_url'          => $posterUrl,
                'cinema_name'         => (string)($r->cinema_source->cinema_name ?? ''),
                'caption_label'       => (string)$r->caption_type,
                'caption_badge_class' => $badgeClass,
                'time'                => $start ? $start->format('g:i A') : '',
                'day'                 => $dayLabel,
                'booking_url'         => (string)$r->booking_url,
            ];
        }

        $preferences = \App\Service\UserPreferenceService::read($uid);
        $firstNameParts = preg_split('/\\s+/', trim((string)($auth['name'] ?? '')));
        $firstName = !empty($firstNameParts[0]) ? $firstNameParts[0] : 'there';

        return $this->json(200, [
            'first_name' => $firstName,
            'stats' => [
                'saved_movies'    => count($savedMovieIds),
                'saved_cinemas'   => count($cinemaIds),
                // Approximation: count of emails sent to this user in the
                // last 7 days. Resets naturally so the badge doesn't grow
                // forever; matches the cadence of the weekly digest cron.
                'unread_alerts'   => (function () use ($uid) {
                    // Returning null for 0 lets the sidebar badge stay
                    // empty (data-source pipeline skips null values),
                    // which the CSS :empty rule then hides entirely.
                    // No noisy "0" badge after the response lands.
                    $n = FactoryLocator::get('Table')->get('UserEmailLogs')
                        ->find()
                        ->where([
                            'user_id'    => $uid,
                            'sent_at >=' => date('Y-m-d H:i:s', strtotime('-7 days')),
                        ])
                        ->count();
                    return $n > 0 ? $n : null;
                })(),
                'sessions_viewed' => 0,
            ],
            'upcoming_sessions' => $upcoming,
            'alerts'            => [],
            'saved_cinemas'     => $cinemaList,
            'preferences'       => $preferences,
        ]);
    }

    public function customerSavedMovies(): ?Response
    {
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);

        $uid = (int)$auth['id'];
        $saved = FactoryLocator::get('Table')->get('UserSavedMovies');

        $rows = $saved->find()
            ->contain(['Movies'])
            ->where(['UserSavedMovies.user_id' => $uid])
            ->orderByDesc('UserSavedMovies.created')
            ->all();

        $tmdb = new \App\Service\TmdbPosterService();
        $movies = [];
        $req = $this->request;
        $publicHost = function () use ($req) {
            $uri = $req->getUri();
            $host = $req->getHeaderLine('X-Forwarded-Host') ?: $uri->getHost();
            $scheme = $req->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();
            return $scheme . '://' . $host;
        };

        foreach ($rows as $r) {
            if (empty($r->movie)) continue;
            $m = $r->movie;
            $rawPayload = json_decode((string)($m->raw_payload ?? ''), true) ?: [];
            $rating  = '';
            $runtime = '';
            foreach (['Rating', 'RatingCode', 'classification', 'Classification', 'rating'] as $k) {
                if (!empty($rawPayload[$k]) && is_string($rawPayload[$k])) { $rating = $rawPayload[$k]; break; }
            }
            foreach (['RunningTime', 'runtime', 'Runtime', 'duration'] as $k) {
                if (!empty($rawPayload[$k])) { $runtime = (string)(int)$rawPayload[$k]; break; }
            }

            $posterRaw = (new \App\Service\TmdbPosterService())->posterUrlOrPlaceholder(
                (string)$m->title, (string)($m->poster_url ?? '')
            );
            $isAbs = preg_match('#^https?://#', $posterRaw) === 1;
            $posterUrl = $isAbs ? $posterRaw : $publicHost() . '/img/' . ltrim($posterRaw, '/');

            $createdAt = $r->created;
            $savedLabel = $createdAt instanceof \DateTimeInterface
                ? 'Saved ' . $createdAt->format('j M')
                : '';

            $movies[] = [
                'slug'            => (string)$m->slug,
                'title'           => (string)$m->title,
                'poster_url'      => $posterUrl,
                'rating'          => $rating,
                'runtime_min'     => $runtime,
                'release_year'    => !empty($m->release_year) ? (string)$m->release_year : '',
                'caption_label'   => 'Captioned',
                'saved_at_label'  => $savedLabel,
                'detail_url'      => '/movies/' . $m->slug . '/',
            ];
        }

        return $this->json(200, [
            'total_count' => count($movies),
            'movies'      => $movies,
        ]);
    }

    public function customerSaveMovie(): ?Response
    {
        if (!$this->request->is('post')) return $this->json(405, ['error' => 'POST required']);
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);

        $slug = trim((string)$this->request->getData('slug'));
        if ($slug === '') return $this->json(400, ['error' => 'slug required']);

        $movies = FactoryLocator::get('Table')->get('Movies');
        $saved  = FactoryLocator::get('Table')->get('UserSavedMovies');

        $movie = $movies->find()->select(['id'])->where(['slug' => $slug])->first();
        if (!$movie) return $this->json(404, ['error' => 'Movie not found']);

        $uid = (int)$auth['id'];
        $existing = $saved->find()
            ->where(['user_id' => $uid, 'movie_id' => (int)$movie->id])
            ->first();
        if ($existing) {
            $saved->delete($existing);
            $isSaved = false;
        } else {
            $saved->saveOrFail($saved->newEntity([
                'user_id'  => $uid,
                'movie_id' => (int)$movie->id,
            ]));
            $isSaved = true;
        }
        return $this->json(200, [
            'saved' => $isSaved,
            'count' => $saved->find()->where(['user_id' => $uid])->count(),
            'slug'  => $slug,
        ]);
    }

    public function customerPreferences(): ?Response
    {
        if (!$this->request->is('post')) return $this->json(405, ['error' => 'POST required']);
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);

        $allowed = array_keys(\App\Service\UserPreferenceService::defaults());
        $patch = [];
        foreach ($this->request->getData() as $k => $v) {
            if (!in_array($k, $allowed, true)) continue;
            // Booleans come from JS as true/false; numbers/strings pass through.
            if (is_bool($v)) {
                $patch[$k] = $v ? 1 : 0;
            } else {
                $patch[$k] = $v;
            }
        }
        if (!$patch) return $this->json(400, ['error' => 'No recognised preference keys']);

        \App\Service\UserPreferenceService::save((int)$auth['id'], $patch);
        $prefs = \App\Service\UserPreferenceService::read((int)$auth['id']);
        return $this->json(200, ['ok' => true, 'preferences' => $prefs]);
    }

    public function customerSaveCinema(): ?Response
    {
        if (!$this->request->is('post')) return $this->json(405, ['error' => 'POST required']);
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);

        $cid = (int)$this->request->getData('cinema_id');
        if ($cid <= 0) return $this->json(400, ['error' => 'cinema_id required']);

        $cinemas = FactoryLocator::get('Table')->get('CinemaSources');
        $fav     = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
        if (!$cinemas->exists(['id' => $cid])) return $this->json(404, ['error' => 'Cinema not found']);

        $uid = (int)$auth['id'];
        $existing = $fav->find()
            ->where(['user_id' => $uid, 'cinema_source_id' => $cid])
            ->first();
        if ($existing) {
            $fav->delete($existing);
            $isSaved = false;
        } else {
            $fav->saveOrFail($fav->newEntity([
                'user_id'          => $uid,
                'cinema_source_id' => $cid,
            ]));
            $isSaved = true;
        }
        return $this->json(200, [
            'saved'     => $isSaved,
            'count'     => $fav->find()->where(['user_id' => $uid])->count(),
            'cinema_id' => $cid,
        ]);
    }

    /**
     * GET /api/cinemas/chains
     * Distinct active chains with counts. Powers the chain filter
     * dropdowns on /movies/, /sessions/ and the home hero search -
     * 150-cinema list was too long; chain list (6 entries) is the
     * right granularity.
     */
    public function cinemasChains(): ?Response
    {
        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->select(['chain'])
            ->where(['is_active' => true, 'chain IS NOT' => null, 'chain !=' => ''])
            ->groupBy('chain')
            ->orderByAsc('chain')
            ->disableHydration();

        // Friendly labels for chain names that read as CamelCase in the
        // db. Stored value stays as-is so existing URLs / filter params
        // / scraper rows keep working - only the display label is munged
        // for the dropdown. Keep this map tiny: most chains (Event,
        // Hoyts, Palace, Village, Independent) are already one word.
        $labelOverrides = [
            'MovingStory' => 'Moving Story',
        ];

        $out = [];
        foreach ($rows as $r) {
            $name = (string)$r['chain'];
            $out[] = [
                'value' => $name,
                'label' => $labelOverrides[$name] ?? $name,
            ];
        }
        return $this->json(200, $out);
    }

    public function cinemasList(): ?Response
    {
        // Optional ?chain=X and ?state=Y filters so the dropdown can
        // narrow the cinema list as the user makes upstream selections
        // (chain Hoyts + state VIC -> only Hoyts VIC cinemas).
        $chain = trim((string)$this->request->getQuery('chain', ''));
        $state = trim((string)$this->request->getQuery('state', ''));
        $conds = ['is_active' => true];
        if ($chain !== '') $conds['chain'] = $chain;
        if ($state !== '') $conds['state_code'] = $state;

        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->where($conds)
            ->select(['id', 'chain', 'cinema_name'])
            ->orderByAsc('cinema_name')
            ->all();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'value' => (string)$r->id,
                'label' => (string)$r->cinema_name,
            ];
        }
        return $this->json(200, $out);
    }

    private function json(int $status, array $body): Response
    {
        return $this->response
            ->withType('application/json')
            ->withStatus($status)
            ->withStringBody(json_encode($body, JSON_UNESCAPED_SLASHES));
    }

    /**
     * Shared auth guard for /api/b2b/*. Returns the session user array if
     * they're an approved cinema operator with a cinema assigned, otherwise
     * returns a Response that the caller should pass back.
     *
     * Three things have to be true:
     *   - logged in
     *   - role = cinema (set when their application was approved)
     *   - status = active (admin actually clicked approve)
     *   - cinema_source_id is set (every approved cinema operator has one)
     */
    private function requireB2b()
    {
        $a = (array)$this->request->getSession()->read('Auth.user');
        if (empty($a['id'])) {
            return $this->json(401, ['error' => 'Not logged in']);
        }
        if (($a['role'] ?? '') !== 'cinema') {
            return $this->json(403, ['error' => 'Cinema operator access only']);
        }
        if (($a['status'] ?? '') !== 'active') {
            return $this->json(403, ['error' => 'Your application is still pending approval']);
        }
        if (empty($a['cinema_source_id'])) {
            return $this->json(403, ['error' => 'No cinema linked to this account']);
        }
        return $a;
    }

    /**
     * GET /api/b2b/overview
     * Tiny dashboard payload: counts + the cinema's own profile bits.
     * We compute sessions split by past/future so the portal can show
     * "X upcoming, Y in last 30 days" without a second call.
     */
    public function b2bOverview(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;

        $cs   = FactoryLocator::get('Table')->get('CinemaSources');
        $ms   = FactoryLocator::get('Table')->get('MovieSessions');
        $cid  = (int)$auth['cinema_source_id'];
        $now  = date('Y-m-d H:i:s');
        $cut  = date('Y-m-d', strtotime('-30 days'));

        $cinema = $cs->find()
            ->where(['id' => $cid])
            ->select(['id', 'chain', 'cinema_name', 'state_code', 'address', 'cinema_url', 'is_active'])
            ->disableHydration()
            ->first();

        if (!$cinema) {
            return $this->json(404, ['error' => 'Cinema not found']);
        }

        $totalSessions   = $ms->find()->where(['cinema_source_id' => $cid])->count();
        $upcoming        = $ms->find()->where([
            'cinema_source_id' => $cid,
            'session_start >=' => $now,
        ])->count();
        $recent30        = $ms->find()->where([
            'cinema_source_id' => $cid,
            'session_date >='  => $cut,
            'session_start <'  => $now,
        ])->count();

        $nextRow = $ms->find()
            ->select(['session_start'])
            ->where([
                'cinema_source_id' => $cid,
                'session_start >=' => $now,
            ])
            ->orderByAsc('session_start')
            ->disableHydration()
            ->first();
        $nextAt = $nextRow && !empty($nextRow['session_start'])
            ? (is_string($nextRow['session_start'])
                ? $nextRow['session_start']
                : $nextRow['session_start']->format('D, j M, g:i A'))
            : null;

        // Pending change-requests for this cinema. Shows up as a card on
        // /b2b/ overview so the operator can see at a glance that they
        // have edits waiting for admin review.
        $pendingChanges = FactoryLocator::get('Table')->get('B2bChangeRequests')
            ->find()
            ->where(['cinema_source_id' => $cid, 'status' => 'pending'])
            ->count();

        return $this->json(200, [
            'cinema'           => $cinema,
            'total_sessions'   => $totalSessions,
            'upcoming'         => $upcoming,
            'recent_30_days'   => $recent30,
            'next_session_at'  => $nextAt,
            'pending_changes'  => $pendingChanges,
        ]);
    }

    /**
     * GET /api/b2b/cinemas
     * Returns the operator's own cinema row(s). Today that's a single row,
     * but the schema allows for an operator owning multiple chains down the
     * line so we return an array, not an object.
     */
    public function b2bCinemasData(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;

        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->where(['id' => (int)$auth['cinema_source_id']])
            ->select(['id', 'chain', 'state_code', 'cinema_name', 'address', 'cinema_url', 'is_active'])
            ->orderByAsc('cinema_name')
            ->disableHydration();

        return $this->json(200, ['rows' => $rows->toArray()]);
    }

    /**
     * GET /api/b2b/sessions
     * Sessions table scoped to the operator's cinema_source_id. Mirrors
     * the admin sessions-table.json shape so the portal can reuse the
     * same Tabulator config.
     */
    public function b2bSessionsData(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;

        ini_set('memory_limit', '256M');
        set_time_limit(60);

        $rows = FactoryLocator::get('Table')->get('MovieSessions')
            ->find()
            ->select([
                'id'                   => 'MovieSessions.id',
                'movie_id'             => 'MovieSessions.movie_id',
                'movie_title'          => 'Movies.title',
                'cinema_source_id'     => 'MovieSessions.cinema_source_id',
                'cinema_name'          => 'CinemaSources.cinema_name',
                'chain'                => 'MovieSessions.chain',
                'caption_type'         => 'MovieSessions.caption_type',
                'session_date'         => 'MovieSessions.session_date',
                'session_time_display' => 'MovieSessions.session_time_display',
                'session_start'        => 'MovieSessions.session_start',
                'booking_url'          => 'MovieSessions.booking_url',
                'is_accessible'        => 'MovieSessions.is_accessible',
            ])
            ->leftJoinWith('Movies')
            ->leftJoinWith('CinemaSources')
            ->where(['MovieSessions.cinema_source_id' => (int)$auth['cinema_source_id']])
            ->orderByAsc('MovieSessions.session_start')
            ->disableHydration();

        $out = [];
        foreach ($rows as $r) {
            $r['session_date']  = $r['session_date']  instanceof \DateTimeInterface ? $r['session_date']->format('Y-m-d')      : (string)$r['session_date'];
            $r['session_start'] = $r['session_start'] instanceof \DateTimeInterface ? $r['session_start']->format('Y-m-d H:i') : (string)$r['session_start'];
            $r['is_accessible'] = (int)$r['is_accessible'];
            $out[] = $r;
        }

        return $this->json(200, ['rows' => $out]);
    }

    /**
     * GET /api/b2b/cinemas.xlsx - operator-scoped export. Re-uses the same
     * column order as the admin export so admins can copy/paste between
     * sheets without column shuffling.
     */
    public function b2bCinemasExport(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;
        ini_set('memory_limit', '256M');
        set_time_limit(60);

        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->where(['id' => (int)$auth['cinema_source_id']])
            ->select(['id', 'chain', 'state_code', 'cinema_name', 'address', 'cinema_url', 'is_active'])
            ->orderByAsc('cinema_name')
            ->disableHydration();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cinemas');

        $headers = ['id', 'chain', 'state_code', 'cinema_name', 'address', 'cinema_url', 'is_active'];
        foreach ($headers as $ci => $h) {
            $sheet->setCellValue([$ci + 1, 1], $h);
        }

        $rowIdx = 2;
        foreach ($rows as $r) {
            $cells = [
                (int)$r['id'],
                (string)$r['chain'],
                (string)$r['state_code'],
                (string)$r['cinema_name'],
                (string)$r['address'],
                (string)$r['cinema_url'],
                (int)$r['is_active'],
            ];
            foreach ($cells as $ci => $v) {
                $sheet->setCellValue([$ci + 1, $rowIdx], $v);
            }
            $rowIdx++;
        }
        $sheet->freezePane('A2');
        $widths = ['A'=>7,'B'=>14,'C'=>10,'D'=>30,'E'=>50,'F'=>50,'G'=>10];
        foreach ($widths as $col => $w) $sheet->getColumnDimension($col)->setWidth($w);

        $filename = 'my-cinema-' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $body = ob_get_clean();

        return $this->response
            ->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($body);
    }

    /**
     * GET /api/b2b/sessions.xlsx - operator-scoped sessions export. Same
     * columns as admin sessionsTableExport so the operator can edit and
     * upload it back later (Phase 3 import side).
     */
    public function b2bSessionsExport(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $rows = FactoryLocator::get('Table')->get('MovieSessions')
            ->find()
            ->select([
                'id'                   => 'MovieSessions.id',
                'movie_id'             => 'MovieSessions.movie_id',
                'movie_title'          => 'Movies.title',
                'cinema_source_id'     => 'MovieSessions.cinema_source_id',
                'cinema_name'          => 'CinemaSources.cinema_name',
                'chain'                => 'MovieSessions.chain',
                'caption_type'         => 'MovieSessions.caption_type',
                'session_date'         => 'MovieSessions.session_date',
                'session_time_display' => 'MovieSessions.session_time_display',
                'session_start'        => 'MovieSessions.session_start',
                'booking_url'          => 'MovieSessions.booking_url',
                'is_accessible'        => 'MovieSessions.is_accessible',
            ])
            ->leftJoinWith('Movies')
            ->leftJoinWith('CinemaSources')
            ->where(['MovieSessions.cinema_source_id' => (int)$auth['cinema_source_id']])
            ->orderByAsc('MovieSessions.session_start')
            ->disableHydration();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sessions');

        $headers = [
            'id', 'movie_id', 'movie_title', 'cinema_source_id', 'cinema_name',
            'chain', 'caption_type', 'session_date', 'session_time_display',
            'session_start', 'booking_url', 'is_accessible',
        ];
        foreach ($headers as $ci => $h) {
            $sheet->setCellValue([$ci + 1, 1], $h);
        }

        $rowIdx = 2;
        foreach ($rows as $r) {
            $sd = $r['session_date']  instanceof \DateTimeInterface ? $r['session_date']->format('Y-m-d')      : (string)$r['session_date'];
            $ss = $r['session_start'] instanceof \DateTimeInterface ? $r['session_start']->format('Y-m-d H:i') : (string)$r['session_start'];
            $cells = [
                (int)$r['id'],
                (int)$r['movie_id'],
                (string)$r['movie_title'],
                (int)$r['cinema_source_id'],
                (string)$r['cinema_name'],
                (string)$r['chain'],
                (string)$r['caption_type'],
                $sd,
                (string)$r['session_time_display'],
                $ss,
                (string)$r['booking_url'],
                (int)$r['is_accessible'],
            ];
            foreach ($cells as $ci => $v) {
                $sheet->setCellValue([$ci + 1, $rowIdx], $v);
            }
            $rowIdx++;
        }
        $sheet->freezePane('A2');
        $widths = ['A'=>7,'B'=>9,'C'=>30,'D'=>13,'E'=>25,'F'=>10,'G'=>18,
                   'H'=>12,'I'=>13,'J'=>18,'K'=>50,'L'=>11];
        foreach ($widths as $col => $w) $sheet->getColumnDimension($col)->setWidth($w);

        $filename = 'my-sessions-' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $body = ob_get_clean();

        return $this->response
            ->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($body);
    }


    /**
     * POST /api/b2b/sessions/import  (multipart, field name "file")
     *
     * Parse the uploaded xlsx/csv, validate basic shape, then queue a
     * change-request for admin review. Nothing touches MovieSessions
     * directly - the admin approval step is what actually applies the
     * change.
     *
     * Columns we read (mirrors b2bSessionsExport output):
     *   id, movie_id, caption_type, session_date, session_time_display,
     *   session_start, booking_url, is_accessible
     *
     * Rows with id > 0 = update intent. Rows with blank/0 id = insert intent
     * (admin approval will resolve any movie_title -> movie_id linking).
     * Missing rows are NOT treated as deletes for safety; explicit
     * delete tooling lands later.
     */
    public function b2bSessionsImport(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;
        $this->request->allowMethod(['post']);
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $file = $this->request->getUploadedFile('file');
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json(400, ['error' => 'No file uploaded']);
        }

        $tmp = $file->getStream()->getMetadata('uri');
        $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));

        try {
            $reader = $ext === 'csv'
                ? new \PhpOffice\PhpSpreadsheet\Reader\Csv()
                : new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            // setReadDataOnly skips style + formula parsing - much lighter
            // on memory for the 20k+ row session sheets.
            $reader->setReadDataOnly(true);
            $rowsRead = $reader->load($tmp)->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            return $this->json(400, ['error' => 'Could not parse file: ' . $e->getMessage()]);
        }

        if (count($rowsRead) < 2) {
            return $this->json(400, ['error' => 'File has no data rows']);
        }

        // Phase 4: structured validation. Strict by design - any row error
        // aborts the upload so the operator can fix the file and resubmit.
        // pinnedCinemaId forces every row to the operator's own cinema and
        // flags mismatches.
        $cinemaId  = (int)$auth['cinema_source_id'];
        $validator = new \App\Service\SessionsImportValidator($cinemaId);
        $result    = $validator->validate($rowsRead);
        if (!$result['ok']) {
            return $this->json(400, [
                'error'  => 'Validation failed. Fix the highlighted rows and resubmit.',
                'errors' => $result['errors'],
            ]);
        }

        $proposed = $result['rows'];
        $inserts  = 0; $updates = 0;
        foreach ($proposed as $r) {
            if (!empty($r['id'])) $updates++; else $inserts++;
        }

        $summary = trim(
            ($inserts > 0 ? $inserts . ' new'      : '')
            . (($inserts > 0 && $updates > 0) ? ', ' : '')
            . ($updates > 0 ? $updates . ' updated' : '')
        );

        $cr  = FactoryLocator::get('Table')->get('B2bChangeRequests');
        $row = $cr->newEntity([
            'user_id'          => (int)$auth['id'],
            'cinema_source_id' => $cinemaId,
            'entity_type'      => 'sessions',
            'payload'          => json_encode($proposed, JSON_UNESCAPED_SLASHES),
            'summary'          => $summary,
            'status'           => 'pending',
        ], ['accessibleFields' => [
            'user_id' => true, 'cinema_source_id' => true, 'entity_type' => true,
            'payload' => true, 'summary' => true, 'status' => true,
        ]]);

        try {
            $cr->saveOrFail($row);
        } catch (\Throwable $e) {
            return $this->json(500, ['error' => 'Could not queue change-request: ' . $e->getMessage()]);
        }

        return $this->json(200, [
            'ok'      => true,
            'id'      => $row->id,
            'summary' => $summary,
            'rows'    => count($proposed),
            'errors'  => $errors,
        ]);
    }

    /**
     * GET /api/b2b/change-requests
     * Operator's own queue (latest first). Useful for showing "you have
     * X pending" on the portal overview.
     */
    public function b2bChangeRequests(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;

        $rows = FactoryLocator::get('Table')->get('B2bChangeRequests')
            ->find()
            ->where(['cinema_source_id' => (int)$auth['cinema_source_id']])
            ->select(['id', 'entity_type', 'summary', 'status', 'admin_note', 'reviewed_at', 'created'])
            ->orderByDesc('created')
            ->limit(50)
            ->disableHydration();

        $out = [];
        foreach ($rows as $r) {
            $r['created']     = $r['created']     instanceof \DateTimeInterface ? $r['created']->format('Y-m-d H:i')     : (string)$r['created'];
            $r['reviewed_at'] = $r['reviewed_at'] instanceof \DateTimeInterface ? $r['reviewed_at']->format('Y-m-d H:i') : ($r['reviewed_at'] === null ? null : (string)$r['reviewed_at']);
            $out[] = $r;
        }
        return $this->json(200, ['rows' => $out]);
    }


    /**
     * POST /api/b2b/cinemas/import (multipart)
     * Operator submits an updated row for their OWN cinema (only). The
     * pinned-cinema validator rejects inserts and any row pointing at a
     * different cinema. Goes through the same change-request queue as
     * sessions.
     */
    public function b2bCinemasImport(): ?Response
    {
        $auth = $this->requireB2b();
        if ($auth instanceof Response) return $auth;
        $this->request->allowMethod(['post']);
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $file = $this->request->getUploadedFile('file');
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->json(400, ['error' => 'No file uploaded']);
        }

        $tmp = $file->getStream()->getMetadata('uri');
        $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
        try {
            $reader = $ext === 'csv'
                ? new \PhpOffice\PhpSpreadsheet\Reader\Csv()
                : new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            // setReadDataOnly skips style + formula parsing - much lighter
            // on memory for the 20k+ row session sheets.
            $reader->setReadDataOnly(true);
            $rowsRead = $reader->load($tmp)->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            return $this->json(400, ['error' => 'Could not parse file: ' . $e->getMessage()]);
        }

        $cinemaId  = (int)$auth['cinema_source_id'];
        $validator = new \App\Service\CinemasImportValidator($cinemaId);
        $result    = $validator->validate($rowsRead);
        if (!$result['ok']) {
            return $this->json(400, [
                'error'  => 'Validation failed. Fix the highlighted rows and resubmit.',
                'errors' => $result['errors'],
            ]);
        }

        $proposed = $result['rows'];
        $summary  = count($proposed) . ' cinema-row edit' . (count($proposed) === 1 ? '' : 's');

        $cr  = FactoryLocator::get('Table')->get('B2bChangeRequests');
        $row = $cr->newEntity([
            'user_id'          => (int)$auth['id'],
            'cinema_source_id' => $cinemaId,
            'entity_type'      => 'cinemas',
            'payload'          => json_encode($proposed, JSON_UNESCAPED_SLASHES),
            'summary'          => $summary,
            'status'           => 'pending',
        ], ['accessibleFields' => [
            'user_id' => true, 'cinema_source_id' => true, 'entity_type' => true,
            'payload' => true, 'summary' => true, 'status' => true,
        ]]);

        try {
            $cr->saveOrFail($row);
        } catch (\Throwable $e) {
            return $this->json(500, ['error' => 'Could not queue change-request: ' . $e->getMessage()]);
        }

        return $this->json(200, [
            'ok'      => true,
            'id'      => $row->id,
            'summary' => $summary,
            'rows'    => count($proposed),
            'errors'  => [],
        ]);
    }


    /**
     * POST /api/reset-password  body: { token, password }
     * Validates the token + expiry, sets the new password, clears the
     * token. JSON variant of UsersController::resetPassword so the WP
     * /reset-password/ page can submit cleanly via fetch.
     */
    public function resetPassword(): ?Response
    {
        if (!$this->request->is('post')) return $this->json(405, ['error' => 'POST required']);

        $token    = trim((string)$this->request->getData('token', ''));
        $password = (string)$this->request->getData('password', '');

        if ($token === '' || strlen($token) < 16) {
            return $this->json(400, ['ok' => false, 'error' => 'Invalid reset link.']);
        }
        if ($err = $this->validatePassword($password)) {
            return $this->json(400, ['ok' => false, 'error' => $err, 'field' => 'password']);
        }

        $users = FactoryLocator::get('Table')->get('Users');
        $user  = $users->find()
            ->where([
                'password_reset_token' => $token,
                'password_reset_expires >=' => new \Cake\I18n\DateTime(),
            ])
            ->first();

        if (!$user) {
            return $this->json(400, ['ok' => false, 'error' => 'The reset link is invalid or has expired. Request a new one.']);
        }

        // UsersTable::beforeSave re-hashes any dirty password; pass plaintext.
        $user = $users->patchEntity($user, ['password' => $password], ['fields' => ['password']]);
        if ($user->getErrors()) {
            return $this->json(400, ['ok' => false, 'error' => 'Password did not pass validation.']);
        }

        $user->password_reset_token = null;
        $user->password_reset_expires = null;

        try {
            $users->saveOrFail($user);
        } catch (\Throwable $e) {
            return $this->json(500, ['ok' => false, 'error' => 'Could not save new password.']);
        }

        return $this->json(200, ['ok' => true, 'message' => 'Password reset. You can sign in now.']);
    }

    /**
     * GET /api/customer/my-cinemas
     * Customer's favourite cinemas. Returns one row per favourite with
     * enough metadata to render a card + a working "remove" button.
     */
    public function customerMyCinemas(): ?Response
    {
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);
        $uid = (int)$auth['id'];

        $rows = FactoryLocator::get('Table')->get('UserFavouriteCinemas')
            ->find()
            ->contain(['CinemaSources'])
            ->where(['UserFavouriteCinemas.user_id' => $uid])
            ->orderByAsc('UserFavouriteCinemas.created')
            ->all();

        $out = [];
        foreach ($rows as $r) {
            $c = $r->cinema_source;
            if (!$c) continue;
            $out[] = [
                'cinema_id'   => (int)$c->id,
                'name'        => (string)$c->cinema_name,
                'chain'       => (string)$c->chain,
                'state_code'  => (string)$c->state_code,
                'address'     => (string)$c->address,
                'cinema_url'  => (string)$c->cinema_url,
                'is_active'   => (bool)$c->is_active,
                'saved_at'    => $r->created instanceof \DateTimeInterface ? $r->created->format('j M Y') : '',
            ];
        }
        return $this->json(200, ['rows' => $out]);
    }

    /**
     * GET /api/customer/alerts
     * Customer's alert + email history (from user_email_logs). One row
     * per email, newest first. Lets the customer see what we've sent
     * them and confirm the digest / new-release alerts are actually
     * landing.
     */
    public function customerAlerts(): ?Response
    {
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);
        $uid = (int)$auth['id'];

        $rows = FactoryLocator::get('Table')->get('UserEmailLogs')
            ->find()
            ->where(['user_id' => $uid])
            ->orderByDesc('sent_at')
            ->limit(50)
            ->disableHydration();

        $out = [];
        foreach ($rows as $r) {
            $when = $r['sent_at'];
            $whenStr = $when instanceof \DateTimeInterface
                ? $when->format('D j M Y, g:i A')
                : (string)$when;
            // Friendlier label for email_type machine names.
            $typeLabel = match ((string)$r['email_type']) {
                'weekly_digest'      => 'Weekly digest',
                'new_session_alert'  => 'New release alert',
                'password_reset'     => 'Password reset',
                default              => ucwords(str_replace('_', ' ', (string)$r['email_type'])),
            };
            $out[] = [
                'id'         => (int)$r['id'],
                'type'       => (string)$r['email_type'],
                'type_label' => $typeLabel,
                'subject'    => (string)$r['subject'],
                'sent_at'    => $whenStr,
                'status'     => (string)$r['status'],
                'recipient'  => (string)$r['recipient_email'],
            ];
        }

        $prefs = \App\Service\UserPreferenceService::read($uid);
        return $this->json(200, [
            'rows'        => $out,
            'preferences' => [
                'weekly_digest' => (bool)($prefs['weekly_digest'] ?? false),
                'new_releases'  => (bool)($prefs['new_releases'] ?? false),
            ],
        ]);
    }

    /**
     * GET /api/customer/session-history
     * Past sessions at the customer's favourite cinemas that match
     * their captioning preference. Approximates a "you might have
     * attended these" feed - we don't track real attendance.
     *
     * Falls back to all chains if the customer has no favourites yet,
     * so the panel isn't empty on first login.
     */
    public function customerSessionHistory(): ?Response
    {
        $auth = $this->request->getSession()->read('Auth.user');
        if (empty($auth['id'])) return $this->json(401, ['error' => 'Login required']);
        $uid = (int)$auth['id'];

        $cinemaIds = FactoryLocator::get('Table')->get('UserFavouriteCinemas')
            ->find()->select(['cinema_source_id'])
            ->where(['user_id' => $uid])
            ->all()->extract('cinema_source_id')->toList();

        $now = date('Y-m-d H:i:s');
        $cut = date('Y-m-d H:i:s', strtotime('-90 days'));

        $q = FactoryLocator::get('Table')->get('MovieSessions')->find()
            ->contain(['Movies', 'CinemaSources'])
            ->where([
                'session_start <'  => $now,
                'session_start >=' => $cut,
                // Per client (May 2026): hide CC / Audio Description /
                // Sensory Screening from the customer history view too -
                // same gate as the dashboard upcoming list.
                'OR' => [
                    ['caption_type LIKE' => '%Open Captions%'],
                    ['caption_type LIKE' => '%English Subtitles%'],
                ],
            ])
            ->orderByDesc('session_start')
            ->limit(50);
        if ($cinemaIds) {
            $q = $q->where(['cinema_source_id IN' => $cinemaIds]);
        }

        $out = [];
        foreach ($q->all() as $r) {
            $poster = '';
            try {
                $poster = (new \App\Service\TmdbPosterService())
                    ->posterUrlOrPlaceholder((string)($r->movie->title ?? ''), (string)($r->movie->poster_url ?? ''));
            } catch (\Throwable $e) {
                $poster = (string)($r->movie->poster_url ?? '');
            }
            $out[] = [
                'movie_title'  => (string)($r->movie->title ?? ''),
                'movie_slug'   => (string)($r->movie->slug ?? ''),
                'poster_url'   => $poster,
                'cinema_name'  => (string)($r->cinema_source->cinema_name ?? ''),
                'caption_type' => (string)$r->caption_type,
                'session_date' => $r->session_start ? $r->session_start->format('D j M Y') : '',
                'session_time' => $r->session_start ? $r->session_start->format('g:i A') : '',
            ];
        }
        return $this->json(200, [
            'rows' => $out,
            'has_favourites' => !empty($cinemaIds),
        ]);
    }

}
