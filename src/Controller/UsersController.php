<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\FactoryLocator;
use Cake\I18n\FrozenTime;
use Cake\Routing\Router;

class UsersController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
    }

    public function auth()
    {
        $mode = (string)$this->request->getQuery('mode', 'login');
        $user = $this->Users->newEmptyEntity();
        $session = $this->request->getSession();

        if (!$this->request->is('post') && $session->check('Auth.user')) {
            if (in_array($mode, ['login', 'register'], true)) {
                $existingUser = $session->read('Auth.user');
                if (($existingUser['role'] ?? 'user') === 'admin') {
                    return $this->redirect(['action' => 'adminDashboard']);
                }

                return $this->redirect(['action' => 'dashboard']);
            }
        }

        if ($this->request->is('post')) {
            $formType = (string)$this->request->getData('form_type', 'login');
            $mode = $formType;

            if ($formType === 'register') {
                $recaptchaToken = (string)$this->request->getData('g-recaptcha-response', '');
                if (!$this->verifyRecaptchaResponse($recaptchaToken)) {
                    $this->Flash->error('Please complete the reCAPTCHA.');
                    $this->set(compact('user', 'mode'));

                    return;
                }

                $email = trim((string)$this->request->getData('email', ''));
                $existingUser = $this->Users->find()
                    ->where(['email' => $email])
                    ->first();

                if ($existingUser) {
                    $this->Flash->error('An account with this email address already exists. Please log in or use a different email.');
                    $this->set(compact('user', 'mode'));

                    return;
                }

                $user = $this->Users->patchEntity($user, $this->request->getData(), [
                    'fields' => ['name', 'email', 'password'],
                ]);
                $user->set('role', 'user', ['guard' => false]);

                if ($this->Users->save($user)) {
                    $session = $this->request->getSession();
                    $session->write('Auth.user', [
                        'id' => $user->id,
                        'email' => $user->email,
                        'name' => $user->name,
                        'created' => $user->created,
                        'role' => (string)($user->role ?? 'user'),
                    ]);

                    $this->Flash->success('Registration successful. You are now logged in.');

                    return $this->redirect(['action' => 'dashboard']);
                }

                $this->Flash->error('Unable to register. Please fix the errors and try again.');
            } elseif ($formType === 'login') {
                $recaptchaToken = (string)$this->request->getData('g-recaptcha-response', '');
                if (!$this->verifyRecaptchaResponse($recaptchaToken)) {
                    $this->Flash->error('Please complete the reCAPTCHA.');
                    $this->set(compact('user', 'mode'));

                    return;
                }

                $email = (string)$this->request->getData('email', '');
                $password = (string)$this->request->getData('password', '');
                $loginScope = (string)$this->request->getData('login_scope', $this->request->getQuery('scope', 'user'));

                $user = $this->Users->find()
                    ->where(['email' => $email])
                    ->first();

                if ($user && password_verify($password, (string)$user->password)) {
                    $role = (string)($user->role ?? 'user');

                    if ($loginScope === 'admin' && $role !== 'admin') {
                        $this->Flash->error('This account does not have admin access.');
                        $this->set(compact('user', 'mode'));

                        return;
                    }

                    $session = $this->request->getSession();
                    $session->write('Auth.user', [
                        'id' => $user->id,
                        'email' => $user->email,
                        'name' => $user->name,
                        'created' => $user->created,
                        'role' => $role,
                    ]);

                    $this->Flash->success('Logged in successfully.');

                    if ($role === 'admin') {
                        return $this->redirect(['action' => 'adminDashboard']);
                    }

                    return $this->redirect(['action' => 'dashboard']);
                }

                $this->Flash->error('Invalid email or password, please try again.');
            } elseif ($formType === 'forgot') {
                $email = (string)$this->request->getData('email', '');

                $user = $this->Users->find()
                    ->where(['email' => $email])
                    ->first();

                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $user->password_reset_token = $token;
                    $user->password_reset_expires = FrozenTime::now()->addHours(1);

                    if ($this->Users->save($user)) {
                        $resetUrl = Router::url(['controller' => 'Users', 'action' => 'resetPassword', $token], true);
                        $this->Flash->success('Password reset link (normally emailed): ' . $resetUrl);
                    } else {
                        $this->Flash->error('Unable to generate reset link. Please try again.');
                    }
                } else {
                    $this->Flash->error('If that email exists, a reset link has been generated.');
                }

                $mode = 'login';
            }
        }

        $this->set(compact('user', 'mode'));
    }

    public function register()
    {
        if ($this->request->is('post')) {
            return $this->redirect('/auth', 307);
        }

        return $this->redirect(['action' => 'auth', '?' => ['mode' => 'register']]);
    }

    public function login()
    {
        if ($this->request->is('post')) {
            return $this->redirect('/auth', 307);
        }

        return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
    }

    public function adminLogin()
    {
        if ($this->request->is('post')) {
            return $this->redirect('/auth?scope=admin', 307);
        }

        return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login', 'scope' => 'admin']]);
    }

    public function logout()
    {
        $session = $this->request->getSession();
        $session->delete('Auth.user');
        $session->delete('Dashboard');

        $this->Flash->success('You have been logged out.');

        return $this->redirect('/');
    }

    public function dashboard()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');

        if (!$authUser) {
            $this->Flash->error('Please log in to access that page.');

            return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
        }

        // Refresh name/created from DB in case it was registered without them in session
        if (empty($authUser['name']) || empty($authUser['created'])) {
            $dbUser = $this->Users->find()->where(['id' => $authUser['id']])->first();
            if ($dbUser) {
                $authUser['name'] = $dbUser->name;
                $authUser['created'] = $dbUser->created;
                $authUser['role'] = (string)($dbUser->role ?? ($authUser['role'] ?? 'user'));
                $session->write('Auth.user', $authUser);
            }
        }

        $userId = (int)$authUser['id'];
        $alertPreferences = $this->readAlertPreferences($session, $userId);
        $activeAlertCount = $this->countActiveAlertCategories($alertPreferences);
        $savedSlugs = $this->readSavedSlugs($session, $userId);
        $savedMovies = $this->buildSavedMoviesList($savedSlugs);
        $allUpcoming = $this->defaultUpcomingSessions();
        $upcomingSessions = $this->filterUpcomingForSaved($allUpcoming, $savedSlugs);

        $this->set(compact(
            'authUser',
            'upcomingSessions',
            'savedMovies',
            'alertPreferences',
            'activeAlertCount',
        ));
    }

    public function adminDashboard()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');

        if (!$authUser) {
            $this->Flash->error('Please log in to access that page.');
            return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login', 'scope' => 'admin']]);
        }

        if (($authUser['role'] ?? 'user') !== 'admin') {
            $this->Flash->error('Admin access only.');
            return $this->redirect(['action' => 'dashboard']);
        }

        if (empty($authUser['name']) || empty($authUser['created'])) {
            $dbUser = $this->Users->find()->where(['id' => $authUser['id']])->first();
            if ($dbUser) {
                $authUser['name'] = $dbUser->name;
                $authUser['created'] = $dbUser->created;
                $authUser['role'] = (string)($dbUser->role ?? 'user');
                $session->write('Auth.user', $authUser);
            }
        }

        $recentMembers = $this->Users->find()
            ->orderByDesc('created')
            ->limit(6)
            ->all()
            ->toList();

        $recentMovies = [];
        $recentSessions = [];
        $cinemaPartners = [];
        $activityFeed = [];
        $adminStats = $this->buildAdminStats();

        try {
            $moviesTable = FactoryLocator::get('Table')->get('Movies');
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');

            $recentMovies = $moviesTable->find()
                ->orderByDesc('modified')
                ->limit(8)
                ->all()
                ->toList();

            $recentSessions = $movieSessionsTable->find()
                ->contain(['Movies', 'CinemaSources'])
                ->orderByDesc('session_start')
                ->limit(10)
                ->all()
                ->toList();

            $cinemaPartners = $cinemaSourcesTable->find()
                ->orderByAsc('cinema_name')
                ->limit(20)
                ->all()
                ->toList();
        } catch (\Throwable $e) {
            // Keep graceful fallback so dashboard still loads even if one query fails
        }

        $activityFeed = $this->adminActivityFeed();

        $this->set(compact(
            'authUser',
            'adminStats',
            'recentMembers',
            'recentMovies',
            'recentSessions',
            'cinemaPartners',
            'activityFeed',
        ));
    }

    public function saveAlerts()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');
        if (!$authUser || !$this->request->is('post')) {
            return $this->redirect(['action' => 'dashboard']);
        }

        $userId = (int)$authUser['id'];
        $prefs = [
            'open_captions' => (bool)$this->request->getData('alert_open_captions'),
            'subtitles' => (bool)$this->request->getData('alert_subtitles'),
            'cinema_hoyts' => (bool)$this->request->getData('alert_cinema_hoyts'),
            'cinema_village' => (bool)$this->request->getData('alert_cinema_village'),
            'cinema_palace' => (bool)$this->request->getData('alert_cinema_palace'),
            'weekly_digest' => (bool)$this->request->getData('alert_weekly_digest'),
            'new_releases' => (bool)$this->request->getData('alert_new_releases'),
        ];
        $this->writeAlertPreferences($session, $userId, $prefs);

        $count = $this->countActiveAlertCategories($prefs);
        $this->Flash->success(
            'Your alert preferences have been saved. Overview now shows ' . $count . ' active alert ' . ($count === 1 ? 'category' : 'categories') . '.'
        );

        return $this->redirect('/dashboard#alerts');
    }

    public function saveMovie()
    {
        if (!$this->request->is('post')) {
            return $this->redirect(['controller' => 'Pages', 'action' => 'home']);
        }

        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');
        if (!$authUser) {
            $this->Flash->error('Please log in to save movies to your list.');

            return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
        }

        $slug = trim((string)$this->request->getData('slug'));
        if (!$this->isAllowedSavedSlug($slug)) {
            $this->Flash->error('That title could not be saved.');

            return $this->redirect($this->safeRedirectTarget());
        }

        $userId = (int)$authUser['id'];
        $slugs = $this->readSavedSlugs($session, $userId);
        if (in_array($slug, $slugs, true)) {
            $this->Flash->success(
                '"' . $this->savedMovieDisplayTitle($slug) . '" is already in your saved movies.'
            );

            return $this->redirect($this->safeRedirectTarget());
        }

        $slugs[] = $slug;
        $this->writeSavedSlugs($session, $userId, $slugs);
        $this->Flash->success(
            'Saved "' . $this->savedMovieDisplayTitle($slug) . '" — open your dashboard to see it in Saved movies.'
        );

        return $this->redirect($this->safeRedirectTarget());
    }

    public function removeSavedMovie()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');
        if (!$authUser || !$this->request->is('post')) {
            return $this->redirect(['action' => 'dashboard']);
        }

        $userId = (int)$authUser['id'];
        $slug = (string)$this->request->getData('slug');
        if ($slug === '' || !$this->isAllowedSavedSlug($slug)) {
            $this->Flash->error('That title could not be removed.');

            return $this->redirect('/dashboard#saved');
        }

        $slugs = $this->readSavedSlugs($session, $userId);
        if (!in_array($slug, $slugs, true)) {
            $this->Flash->error('That title is not in your saved list.');

            return $this->redirect('/dashboard#saved');
        }

        $slugs = array_values(array_filter($slugs, fn ($s) => $s !== $slug));
        $this->writeSavedSlugs($session, $userId, $slugs);

        $displayTitle = $this->savedMovieDisplayTitle($slug);
        $this->Flash->success('You have successfully removed "' . $displayTitle . '" from your saved movies.');

        return $this->redirect('/dashboard#saved');
    }

    public function resetPassword(string $token)
    {
        $user = $this->Users->find()
            ->where([
                'password_reset_token' => $token,
                'password_reset_expires >=' => FrozenTime::now(),
            ])
            ->first();

        if (!$user) {
            $this->Flash->error('The password reset link is invalid or has expired.');

            return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
        }

        if ($this->request->is(['post', 'put'])) {
            $password = (string)$this->request->getData('password', '');

            $user = $this->Users->patchEntity($user, ['password' => $password], [
                'fields' => ['password'],
            ]);

            if (!$user->getErrors()) {
                $user->password_reset_token = null;
                $user->password_reset_expires = null;

                if ($this->Users->save($user)) {
                    $this->Flash->success('Your password has been reset. You can now log in.');

                    return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
                }

                $this->Flash->error('Unable to reset password. Please try again.');
            } else {
                $this->Flash->error('Please fix the validation errors and try again.');
            }
        }

        $this->set(compact('user'));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function savedMovieCatalog(): array
    {
        return [
            'wicked' => [
                'slug' => 'wicked',
                'title' => 'Wicked',
                'poster' => 'posters/wicked.png',
                'caption_types' => ['Open Captions'],
                'next_session' => 'Tonight · 7:20 PM',
            ],
            'your-name' => [
                'slug' => 'your-name',
                'title' => 'Your Name',
                'poster' => 'posters/your-name.png',
                'caption_types' => ['Subtitles'],
                'next_session' => 'Sun · 6:30 PM',
            ],
            'dune-part-two' => [
                'slug' => 'dune-part-two',
                'title' => 'Dune: Part Two',
                'poster' => 'posters/dune-part-two.jpg',
                'caption_types' => ['Open Captions', 'Subtitles'],
                'next_session' => 'Tonight · 8:10 PM',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function defaultUpcomingSessions(): array
    {
        return [
            [
                'movie' => 'Wicked',
                'slug' => 'wicked',
                'poster' => 'posters/wicked.png',
                'date' => 'Today',
                'time' => '7:20 PM',
                'cinema' => 'HOYTS Melbourne Central',
                'suburb' => 'Melbourne CBD',
                'caption' => 'Open Captions',
            ],
            [
                'movie' => 'Inside Out 2',
                'slug' => 'inside-out-2',
                'poster' => 'posters/inside-out-2.jpg',
                'date' => 'Tomorrow',
                'time' => '1:40 PM',
                'cinema' => 'Village Southland',
                'suburb' => 'Cheltenham',
                'caption' => 'Open Captions',
            ],
            [
                'movie' => 'Spirited Away',
                'slug' => 'spirited-away',
                'poster' => 'posters/spirited-away.png',
                'date' => 'Saturday',
                'time' => '5:10 PM',
                'cinema' => 'ACMI',
                'suburb' => 'Fed Square',
                'caption' => 'Subtitles',
            ],
        ];
    }

    /**
     * @param \Cake\Http\Session $session
     * @return array<string, bool>
     */
    private function defaultAlertPreferences(): array
    {
        return [
            'open_captions' => true,
            'subtitles' => true,
            'cinema_hoyts' => true,
            'cinema_village' => false,
            'cinema_palace' => false,
            'weekly_digest' => false,
            'new_releases' => false,
        ];
    }

    /**
     * @param \Cake\Http\Session $session
     * @return array<string, mixed>|null
     */
    private function readUserDashboardBucket($session, int $userId): ?array
    {
        $all = $session->read('Dashboard');
        if (!is_array($all) || !isset($all[$userId]) || !is_array($all[$userId])) {
            return null;
        }

        return $all[$userId];
    }

    /**
     * @param \Cake\Http\Session $session
     */
    private function mergeUserDashboardBucket($session, int $userId, array $patch): void
    {
        $all = $session->read('Dashboard');
        if (!is_array($all)) {
            $all = [];
        }
        $bucket = isset($all[$userId]) && is_array($all[$userId]) ? $all[$userId] : [];
        $all[$userId] = array_merge($bucket, $patch);
        $session->write('Dashboard', $all);
    }

    /**
     * @param \Cake\Http\Session $session
     * @return array<string, bool>
     */
    private function readAlertPreferences($session, int $userId): array
    {
        $bucket = $this->readUserDashboardBucket($session, $userId);
        $stored = is_array($bucket) && isset($bucket['alerts']) && is_array($bucket['alerts'])
            ? $bucket['alerts']
            : [];

        return array_merge($this->defaultAlertPreferences(), $stored);
    }

    /**
     * @param \Cake\Http\Session $session
     * @param array<string, bool> $prefs
     */
    private function writeAlertPreferences($session, int $userId, array $prefs): void
    {
        $this->mergeUserDashboardBucket($session, $userId, ['alerts' => $prefs]);
    }

    /**
     * @param array<string, bool> $prefs
     */
    private function countActiveAlertCategories(array $prefs): int
    {
        $n = 0;
        if (!empty($prefs['open_captions']) || !empty($prefs['subtitles'])) {
            $n++;
        }
        if (!empty($prefs['cinema_hoyts']) || !empty($prefs['cinema_village']) || !empty($prefs['cinema_palace'])) {
            $n++;
        }
        if (!empty($prefs['weekly_digest'])) {
            $n++;
        }
        if (!empty($prefs['new_releases'])) {
            $n++;
        }

        return $n;
    }

    /**
     * Slugs the user has saved. Before any edit, all catalog titles are saved.
     *
     * @param \Cake\Http\Session $session
     * @return list<string>
     */
    private function readSavedSlugs($session, int $userId): array
    {
        $catalogKeys = array_keys($this->savedMovieCatalog());
        $bucket = $this->readUserDashboardBucket($session, $userId);
        if ($bucket === null || !array_key_exists('savedSlugs', $bucket)) {
            return $catalogKeys;
        }
        $saved = $bucket['savedSlugs'];
        if (!is_array($saved)) {
            return $catalogKeys;
        }

        return array_values(array_filter(
            $saved,
            fn ($s) => is_string($s) && $this->isAllowedSavedSlug($s)
        ));
    }

    /**
     * @param \Cake\Http\Session $session
     * @param list<string> $slugs
     */
    private function writeSavedSlugs($session, int $userId, array $slugs): void
    {
        $clean = array_values(array_unique(array_filter(
            $slugs,
            fn ($s) => is_string($s) && $this->isAllowedSavedSlug($s)
        )));
        $this->mergeUserDashboardBucket($session, $userId, ['savedSlugs' => $clean]);
    }

    /**
     * @param list<string> $slugs
     * @return list<array<string, mixed>>
     */
    private function buildSavedMoviesList(array $slugs): array
    {
        $catalog = $this->savedMovieCatalog();
        $out = [];
        foreach ($slugs as $slug) {
            if (!is_string($slug) || $slug === '') {
                continue;
            }
            if (isset($catalog[$slug])) {
                $out[] = $catalog[$slug];

                continue;
            }
            $fromDb = $this->savedMovieRowFromDatabase($slug);
            if ($fromDb !== null) {
                $out[] = $fromDb;
            }
        }

        return $out;
    }

    private function isAllowedSavedSlug(string $slug): bool
    {
        if ($slug === '') {
            return false;
        }
        if (isset($this->savedMovieCatalog()[$slug])) {
            return true;
        }
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');

            return $movies->exists(['slug' => $slug]);
        } catch (\Throwable) {
            return false;
        }
    }

    private function savedMovieDisplayTitle(string $slug): string
    {
        $catalog = $this->savedMovieCatalog();
        if (isset($catalog[$slug]['title'])) {
            return (string)$catalog[$slug]['title'];
        }
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            $row = $movies->find()->select(['title'])->where(['slug' => $slug])->first();
            if ($row) {
                return (string)$row->title;
            }
        } catch (\Throwable) {
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function savedMovieRowFromDatabase(string $slug): ?array
    {
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            $movie = $movies->find()->where(['slug' => $slug])->first();
            if (!$movie) {
                return null;
            }
            $poster = (string)($movie->poster_url ?? '');
            if ($poster === '') {
                $poster = 'posters/wicked.png';
            }

            return [
                'slug' => (string)$movie->slug,
                'title' => (string)$movie->title,
                'poster' => $poster,
                'caption_types' => ['Accessible session'],
                'next_session' => 'See listings',
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array|string
     */
    private function safeRedirectTarget(): array|string
    {
        $target = (string)$this->request->getData('redirect');
        if ($target !== '' && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
            return $target;
        }

        return ['controller' => 'Pages', 'action' => 'home'];
    }

    /**
     * @param list<array<string, mixed>> $sessions
     * @param list<string> $savedSlugs
     * @return list<array<string, mixed>>
     */
    private function filterUpcomingForSaved(array $sessions, array $savedSlugs): array
    {
        if ($savedSlugs === []) {
            return [];
        }
        $set = array_flip($savedSlugs);

        $filtered = array_values(array_filter(
            $sessions,
            fn ($row) => isset($set[(string)($row['slug'] ?? '')])
        ));

        // Also fetch from database for saved slugs
        try {
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $moviesTable = FactoryLocator::get('Table')->get('Movies');

            $dbMovies = $moviesTable->find()
                ->where(['slug IN' => $savedSlugs])
                ->all()
                ->toList();

            $movieIds = array_map(fn($m) => $m->id, $dbMovies);
            $movieMap = [];
            foreach ($dbMovies as $m) {
                $movieMap[$m->id] = $m;
            }

            if (!empty($movieIds)) {
                $dbSessions = $movieSessionsTable->find()
                    ->contain(['CinemaSources'])
                    ->where([
                        'movie_id IN' => $movieIds,
                        'session_start >=' => date('Y-m-d H:i:s')
                    ])
                    ->orderByAsc('session_start')
                    ->limit(20)
                    ->all()
                    ->toList();

                foreach ($dbSessions as $session) {
                    $movie = $movieMap[$session->movie_id];
                    $date = new \DateTime($session->session_start->format('Y-m-d H:i:s'));
                    $isToday = $date->format('Y-m-d') === date('Y-m-d');
                    $isTomorrow = $date->format('Y-m-d') === date('Y-m-d', strtotime('+1 day'));

                    if ($isToday) {
                        $dateStr = 'Today';
                    } elseif ($isTomorrow) {
                        $dateStr = 'Tomorrow';
                    } else {
                        $dateStr = $date->format('l');
                    }

                    $poster = (string)($movie->poster_url ?? '');
                    if ($poster === '') {
                        $poster = 'posters/wicked.png';
                    }

                    $filtered[] = [
                        'movie' => (string)$movie->title,
                        'slug' => (string)$movie->slug,
                        'poster' => $poster,
                        'date' => $dateStr,
                        'time' => $date->format('g:i A'),
                        'cinema' => $session->cinema_source ? (string)$session->cinema_source->cinema_name : 'Unknown Cinema',
                        'suburb' => 'Various Locations',
                        'caption' => (string)$session->caption_type,
                    ];
                }
            }

            // Sort combined list by date/time
            usort($filtered, function($a, $b) {
                $timeA = strtotime(str_replace(['Today', 'Tomorrow'], [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))], $a['date']) . ' ' . $a['time']);
                $timeB = strtotime(str_replace(['Today', 'Tomorrow'], [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))], $b['date']) . ' ' . $b['time']);
                return $timeA <=> $timeB;
            });

        } catch (\Throwable $e) {
            // Ignore DB errors and just return the static filtered list
        }

        return $filtered;
    }


    /**
     * @return array<string, int>
     */
    private function buildAdminStats(): array
    {
        try {
            $moviesTable = FactoryLocator::get('Table')->get('Movies');
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');

            $totalUsers = $this->Users->find()->count();
            $totalAdmins = $this->Users->find()->where(['role' => 'admin'])->count();

            $totalMovies = $moviesTable->find()->count();
            $moviesWithPosters = $moviesTable->find()
                ->where(function ($exp) {
                    return $exp->isNotNull('poster_url')->notEq('poster_url', '');
                })
                ->count();

            $totalSessions = $movieSessionsTable->find()->count();
            $upcomingSessions = $movieSessionsTable->find()
                ->where(['session_start >=' => date('Y-m-d H:i:s')])
                ->count();

            $openCaptionSessions = $movieSessionsTable->find()
                ->where(['caption_type LIKE' => '%Open Captions%'])
                ->count();

            $subtitleSessions = $movieSessionsTable->find()
                ->where(['caption_type LIKE' => '%Subtitles%'])
                ->count();

            $activeCinemaSources = $cinemaSourcesTable->find()
                ->where(['is_active' => true])
                ->count();

            return [
                'totalUsers' => $totalUsers,
                'totalAdmins' => $totalAdmins,
                'totalMovies' => $totalMovies,
                'moviesWithPosters' => $moviesWithPosters,
                'totalSessions' => $totalSessions,
                'upcomingSessions' => $upcomingSessions,
                'openCaptionSessions' => $openCaptionSessions,
                'subtitleSessions' => $subtitleSessions,
                'activeCinemaSources' => $activeCinemaSources,
            ];
        } catch (\Throwable $e) {
            return [
                'totalUsers' => 0,
                'totalAdmins' => 0,
                'totalMovies' => 0,
                'moviesWithPosters' => 0,
                'totalSessions' => 0,
                'upcomingSessions' => 0,
                'openCaptionSessions' => 0,
                'subtitleSessions' => 0,
                'activeCinemaSources' => 0,
            ];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function adminContentQueue(): array
    {
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');
            $rows = $movies->find()
                ->orderByDesc('modified')
                ->limit(8)
                ->all()
                ->toList();

            $out = [];
            foreach ($rows as $movie) {
                $hasPoster = !empty($movie->poster_url);
                $upcomingCount = $movieSessions->find()->where([
                    'movie_id' => $movie->id,
                    'session_start >=' => date('Y-m-d H:i:s'),
                ])->count();

                $tasks = [];
                if (!$hasPoster) {
                    $tasks[] = 'Add poster image';
                }
                if ($upcomingCount === 0) {
                    $tasks[] = 'Add future sessions';
                }
                if ($tasks === []) {
                    $tasks[] = 'Review listing copy';
                }

                $priority = !$hasPoster || $upcomingCount === 0 ? 'High priority' : 'Medium priority';
                $priorityClass = !$hasPoster || $upcomingCount === 0 ? 'high' : 'medium';

                $out[] = [
                    'type' => 'Movie listing',
                    'title' => (string)$movie->title,
                    'priority' => $priority,
                    'priority_class' => $priorityClass,
                    'summary' => 'Poster: ' . ($hasPoster ? 'ready' : 'missing') . '. Upcoming sessions: ' . $upcomingCount . '.',
                    'tasks' => $tasks,
                    'owner' => 'Admin',
                    'updated' => $movie->modified ? 'Updated ' . $movie->modified->format('j M Y, g:i A') : 'Updated recently',
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function adminCinemaPartners(): array
    {
        try {
            $cinemas = FactoryLocator::get('Table')->get('CinemaSources');
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');
            $rows = $cinemas->find()->orderByAsc('cinema_name')->all()->toList();
            $out = [];
            foreach ($rows as $cinema) {
                $lastSession = $movieSessions->find()
                    ->select(['session_start'])
                    ->where(['cinema_source_id' => $cinema->id])
                    ->orderByDesc('session_start')
                    ->first();
                $futureCount = $movieSessions->find()->where([
                    'cinema_source_id' => $cinema->id,
                    'session_start >=' => date('Y-m-d H:i:s'),
                ])->count();

                $status = $cinema->is_active ? 'Healthy' : 'Pending';
                $statusClass = $cinema->is_active ? 'ok' : 'pending';
                if ($cinema->is_active && $futureCount === 0) {
                    $status = 'Reviewing';
                    $statusClass = 'warning';
                }

                $out[] = [
                    'name' => (string)$cinema->cinema_name,
                    'note' => (string)($cinema->address ?: 'No address saved'),
                    'status' => $status,
                    'status_class' => $statusClass,
                    'locations' => '1',
                    'feed' => (string)($cinema->source_mode ?: 'Manual'),
                    'sync' => $lastSession && $lastSession->session_start ? $lastSession->session_start->format('j M Y, g:i A') : 'No sessions yet',
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function adminAlertCampaigns(): array
    {
        try {
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');
            $openCaptions = $movieSessions->find()->where(['caption_type LIKE' => '%Open Captions%'])->count();
            $subtitles = $movieSessions->find()->where(['caption_type LIKE' => '%Subtitles%'])->count();
            $future = $movieSessions->find()->where(['session_start >=' => date('Y-m-d H:i:s')])->count();

            return [
                [
                    'name' => 'Open Captions coverage',
                    'audience' => 'Site data',
                    'status' => 'Live data',
                    'summary' => 'Current number of sessions tagged as Open Captions in the database.',
                    'open' => (string)$openCaptions,
                    'click' => '—',
                    'subscribers' => '—',
                ],
                [
                    'name' => 'Subtitles coverage',
                    'audience' => 'Site data',
                    'status' => 'Live data',
                    'summary' => 'Current number of sessions tagged as Subtitles in the database.',
                    'open' => (string)$subtitles,
                    'click' => '—',
                    'subscribers' => '—',
                ],
                [
                    'name' => 'Upcoming sessions',
                    'audience' => 'Site data',
                    'status' => 'Live data',
                    'summary' => 'Total number of future sessions currently available to users.',
                    'open' => (string)$future,
                    'click' => '—',
                    'subscribers' => '—',
                ],
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function adminActivityFeed(): array
    {
        $feed = [];
        try {
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');
            $latestSessions = $movieSessions->find()
                ->contain(['Movies', 'CinemaSources'])
                ->orderByDesc('modified')
                ->limit(4)
                ->all()
                ->toList();
            foreach ($latestSessions as $row) {
                $feed[] = [
                    'time' => $row->modified ? $row->modified->format('j M H:i') : 'Recent',
                    'title' => 'Session updated: ' . (string)($row->movie->title ?? 'Unknown movie'),
                    'description' => 'Cinema: ' . (string)($row->cinema_source->cinema_name ?? 'Unknown') . ' · ' . (string)$row->caption_type,
                ];
            }
        } catch (\Throwable) {
        }

        try {
            $recentUsers = $this->Users->find()->orderByDesc('created')->limit(2)->all()->toList();
            foreach ($recentUsers as $user) {
                $feed[] = [
                    'time' => $user->created ? $user->created->format('j M H:i') : 'Recent',
                    'title' => 'New member registered',
                    'description' => (string)$user->email,
                ];
            }
        } catch (\Throwable) {
        }

        return array_slice($feed, 0, 6);
    }

}
