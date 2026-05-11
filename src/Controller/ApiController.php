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

        // reCAPTCHA v2 — only enforced when secretKey is configured (the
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
            'id'      => $user->id,
            'email'   => $user->email,
            'name'    => $user->name,
            'role'    => $role,
            'created' => $user->created,
        ]);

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
        $auth = $this->request->getSession()->read('Auth.user');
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

        // Count distinct movie titles (not movie ids) — each chain has its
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
            $user->password_reset_expires = \Cake\I18n\FrozenTime::now()->addHours(1);
            FactoryLocator::get('Table')->get('Users')->saveOrFail($user);

            $req = $this->request;
            $uri = $req->getUri();
            $publicHost = $req->getHeaderLine('X-Forwarded-Host') ?: $uri->getHost();
            $publicScheme = $req->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();
            $resetUrl = $publicScheme . '://' . $publicHost . '/reset-password/' . $token;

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
                $loc = trim((string)$r->cinema_source->address);
                if ((string)$r->cinema_source->state_code !== '') {
                    $loc .= ' · ' . (string)$r->cinema_source->state_code;
                }
                $cinemaList[] = [
                    'cinema_id' => (int)$r->cinema_source->id,
                    'name'      => (string)$r->cinema_source->cinema_name,
                    'location'  => $loc,
                ];
                $cinemaIds[] = (int)$r->cinema_source->id;
            }
        }

        $conds = ['session_start >=' => date('Y-m-d H:i:s')];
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
                ->where(['session_start >=' => date('Y-m-d H:i:s')])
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
            $upcoming[] = [
                'movie_title'         => (string)($r->movie->title ?? ''),
                'cinema_name'         => (string)($r->cinema_source->cinema_name ?? ''),
                'caption_label'       => (string)$r->caption_type,
                'caption_badge_class' => $badgeClass,
                'time'                => $start ? $start->format('g:i A') : '',
                'day'                 => $dayLabel,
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
                'unread_alerts'   => 0,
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

    public function cinemasList(): ?Response
    {
        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->where(['is_active' => true])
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
}
