<?php
declare(strict_types=1);

namespace App\Controller;

use App\Mailer\UserNotificationMailer;
use App\Service\TmdbPosterService;
use App\Service\UserPreferenceService;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\I18n\DateTime;
use Cake\Log\Log;
use Cake\Routing\Router;

class UsersController extends AppController
{
    private const PASSWORD_RESET_EMAIL_SHORT_WINDOW_MINUTES = 15;
    private const PASSWORD_RESET_EMAIL_SHORT_LIMIT = 3;
    private const PASSWORD_RESET_EMAIL_DAILY_WINDOW_HOURS = 24;
    private const PASSWORD_RESET_EMAIL_DAILY_LIMIT = 8;
    private const PASSWORD_RESET_IP_WINDOW_MINUTES = 15;
    private const PASSWORD_RESET_IP_LIMIT = 10;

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
                    $session->renew();
                    $session->write('Auth.user', [
                        'id' => $user->id,
                        'email' => $user->email,
                        'name' => $user->name,
                        'created' => $user->created,
                        'role' => $role,
                    ]);
                    // Single-session enforcement - see ApiController::login.
                    $this->Users->updateAll(
                        ['current_session_id' => $session->id()],
                        ['id' => (int)$user->id]
                    );

                    $this->Flash->success('Logged in successfully.');

                    if ($role === 'admin') {
                        return $this->redirect(['action' => 'adminDashboard']);
                    }

                    return $this->redirect(['action' => 'dashboard']);
                }

                $this->Flash->error('Invalid email or password, please try again.');
            } elseif ($formType === 'forgot') {
                $email = strtolower(trim((string)$this->request->getData('email', '')));
                $limit = $this->passwordResetRateLimitStatus($email);

                if (!empty($limit['limited'])) {
                    $this->recordPasswordResetRequest($email, null, 'blocked', (string)($limit['reason'] ?? 'rate_limited'));
                    Log::notice('Password reset request rate-limited: ' . (string)($limit['reason'] ?? 'rate_limited'), [
                        'scope' => ['email', 'password_reset', 'rate_limit'],
                    ]);

                    // Do not reveal that the request was rate-limited or whether the address exists.
                    $this->Flash->success('If that email exists, a password reset link has been sent.');
                    $mode = 'login';
                    $this->set(compact('user', 'mode'));
                    return;
                }

                $dbUser = null;
                if ($email !== '') {
                    $dbUser = $this->Users->find()
                        ->where(['email' => $email])
                        ->first();
                }

                if ($dbUser) {
                    $token = bin2hex(random_bytes(32));
                    $dbUser->password_reset_token = $token;
                    $dbUser->password_reset_expires = DateTime::now()->addHours(1);

                    if ($this->Users->save($dbUser)) {
                        $resetUrl = Router::url(['controller' => 'Users', 'action' => 'resetPassword', $token], true);

                        try {
                            (new UserNotificationMailer('default'))->send('passwordReset', [$dbUser, $resetUrl]);
                            $this->recordPasswordResetRequest($email, (int)$dbUser->id, 'sent');
                        } catch (\Throwable $e) {
                            $this->recordPasswordResetRequest($email, (int)$dbUser->id, 'send_failed', $e->getMessage());
                            Log::warning('Password reset email failed for user #' . (string)$dbUser->id . ': ' . $e->getMessage(), [
                                'scope' => ['email', 'password_reset'],
                            ]);
                        }
                    } else {
                        $this->recordPasswordResetRequest($email, (int)$dbUser->id, 'token_failed');
                        Log::warning('Unable to save password reset token for ' . $email, [
                            'scope' => ['email', 'password_reset'],
                        ]);
                    }
                } else {
                    $this->recordPasswordResetRequest($email, null, $email === '' ? 'missing_email' : 'no_account');
                }

                // Do not reveal whether the address exists.
                $this->Flash->success('If that email exists, a password reset link has been sent.');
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
        $userPreferences = UserPreferenceService::read($userId);
        $alertPreferences = UserPreferenceService::extractAlertPreferences($userPreferences);
        $activeAlertCount = UserPreferenceService::countActiveAlertCategories($alertPreferences);
        $savedSlugs = $this->readSavedSlugs($session, $userId);

        $savedMovies = $this->buildSavedMoviesList($savedSlugs);
        $favouriteCinemas = $this->buildFavouriteCinemasList($userId);
        $upcomingSessions = $this->getRealUpcomingSessions($savedSlugs, 12);

        $this->set(compact(
            'authUser',
            'upcomingSessions',
            'savedMovies',
            'favouriteCinemas',
            'alertPreferences',
            'activeAlertCount',
            'userPreferences',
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
        UserPreferenceService::save($userId, [
            'alert_open_captions' => $prefs['open_captions'],
            'alert_subtitles' => $prefs['subtitles'],
            'alert_cinema_hoyts' => $prefs['cinema_hoyts'],
            'alert_cinema_village' => $prefs['cinema_village'],
            'alert_cinema_palace' => $prefs['cinema_palace'],
            'alert_weekly_digest' => $prefs['weekly_digest'],
            'alert_new_releases' => $prefs['new_releases'],
        ]);

        $count = UserPreferenceService::countActiveAlertCategories($prefs);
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

        try {
            $moviesTable = FactoryLocator::get('Table')->get('Movies');
            $savedMoviesTable = FactoryLocator::get('Table')->get('UserSavedMovies');

            $movie = $moviesTable->find()
                ->select(['id', 'title', 'slug'])
                ->where(['slug' => $slug])
                ->first();

            if (!$movie) {
                $this->Flash->error('That title could not be saved.');
                return $this->redirect($this->safeRedirectTarget());
            }

            $exists = $savedMoviesTable->exists([
                'user_id' => $userId,
                'movie_id' => (int)$movie->id,
            ]);

            if ($exists) {
                $this->Flash->success('"' . (string)$movie->title . '" is already in your saved movies.');
                return $this->redirect($this->safeRedirectTarget());
            }

            $row = $savedMoviesTable->newEmptyEntity();
            $row->user_id = $userId;
            $row->movie_id = (int)$movie->id;
            $row->created = date('Y-m-d H:i:s');
            $row->modified = date('Y-m-d H:i:s');

            if (!$savedMoviesTable->save($row)) {
                $this->Flash->error('Unable to save that movie. Please try again.');
                return $this->redirect($this->safeRedirectTarget());
            }

            $this->Flash->success(
                'Saved "' . (string)$movie->title . '" - open your dashboard to see it in Saved movies.'
            );
        } catch (\Throwable $e) {
            Log::warning('Save movie failed: ' . $e->getMessage(), ['scope' => ['saved_movies']]);
            $this->Flash->error('Unable to save that movie. Please make sure the database update has been applied.');
        }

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
        if ($slug === '') {
            $this->Flash->error('That title could not be removed.');
            return $this->redirect('/dashboard#saved');
        }

        try {
            $moviesTable = FactoryLocator::get('Table')->get('Movies');
            $savedMoviesTable = FactoryLocator::get('Table')->get('UserSavedMovies');

            $movie = $moviesTable->find()
                ->select(['id', 'title', 'slug'])
                ->where(['slug' => $slug])
                ->first();

            if (!$movie) {
                $this->Flash->error('That title could not be removed.');
                return $this->redirect('/dashboard#saved');
            }

            $row = $savedMoviesTable->find()
                ->where([
                    'user_id' => $userId,
                    'movie_id' => (int)$movie->id,
                ])
                ->first();

            if (!$row) {
                $this->Flash->error('That title is not in your saved list.');
                return $this->redirect('/dashboard#saved');
            }

            $savedMoviesTable->delete($row);
            $this->Flash->success('You have successfully removed "' . (string)$movie->title . '" from your saved movies.');
        } catch (\Throwable $e) {
            Log::warning('Remove saved movie failed: ' . $e->getMessage(), ['scope' => ['saved_movies']]);
            $this->Flash->error('Unable to remove that movie. Please try again.');
        }

        return $this->redirect('/dashboard#saved');
    }

    public function savePreferences()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');

        if (!$authUser || !$this->request->is('post')) {
            $payload = ['success' => false, 'message' => 'Login required.'];
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode($payload));
        }

        $patch = [];

        if ($this->request->getData('view_preference') !== null) {
            $patch['view_preference'] = UserPreferenceService::normaliseViewPreference(
                (string)$this->request->getData('view_preference')
            );
        }

        if ($this->request->getData('high_contrast') !== null) {
            $value = (string)$this->request->getData('high_contrast');
            $patch['high_contrast'] = in_array($value, ['1', 'true', 'on', 'yes'], true);
        }

        if ($patch === []) {
            $payload = ['success' => false, 'message' => 'No preference data was provided.'];
            return $this->response
                ->withType('application/json')
                ->withStringBody(json_encode($payload));
        }

        $ok = UserPreferenceService::save((int)$authUser['id'], $patch);
        $prefs = UserPreferenceService::read((int)$authUser['id']);

        $payload = [
            'success' => $ok,
            'preferences' => [
                'view_preference' => $prefs['view_preference'],
                'high_contrast' => !empty($prefs['high_contrast']),
            ],
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($payload));
    }

    public function saveCinema()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');

        if (!$authUser || !$this->request->is('post')) {
            $this->Flash->error('Please log in to save favourite cinemas.');
            return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
        }

        $cinemaSourceId = (int)$this->request->getData('cinema_source_id');
        if (!$this->isAllowedCinemaSourceId($cinemaSourceId)) {
            $this->Flash->error('That cinema could not be saved.');
            return $this->redirect($this->safeRedirectTarget());
        }

        try {
            $favouritesTable = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
            $exists = $favouritesTable->exists([
                'user_id' => (int)$authUser['id'],
                'cinema_source_id' => $cinemaSourceId,
            ]);

            if (!$exists) {
                $row = $favouritesTable->newEmptyEntity();
                $row->user_id = (int)$authUser['id'];
                $row->cinema_source_id = $cinemaSourceId;
                $row->created = date('Y-m-d H:i:s');
                $row->modified = date('Y-m-d H:i:s');
                $favouritesTable->save($row);
            }

            $this->Flash->success('Saved "' . $this->cinemaDisplayName($cinemaSourceId) . '" to your favourite cinemas.');
        } catch (\Throwable) {
            $this->Flash->error('Unable to save that cinema. Please make sure the database update has been applied.');
        }

        return $this->redirect($this->safeRedirectTarget());
    }

    public function removeCinema()
    {
        $session = $this->request->getSession();
        $authUser = $session->read('Auth.user');

        if (!$authUser || !$this->request->is('post')) {
            return $this->redirect(['action' => 'dashboard']);
        }

        $cinemaSourceId = (int)$this->request->getData('cinema_source_id');
        if ($cinemaSourceId <= 0) {
            $this->Flash->error('That cinema could not be removed.');
            return $this->redirect($this->safeRedirectTarget());
        }

        try {
            $favouritesTable = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
            $row = $favouritesTable->find()
                ->where([
                    'user_id' => (int)$authUser['id'],
                    'cinema_source_id' => $cinemaSourceId,
                ])
                ->first();

            if ($row) {
                $favouritesTable->delete($row);
                $this->Flash->success('Removed "' . $this->cinemaDisplayName($cinemaSourceId) . '" from your favourite cinemas.');
            } else {
                $this->Flash->error('That cinema is not in your favourites.');
            }
        } catch (\Throwable) {
            $this->Flash->error('Unable to remove that cinema. Please try again.');
        }

        return $this->redirect($this->safeRedirectTarget());
    }

    /**
     * One-click HMAC unsubscribe - no login challenge.
     *
     * Australian spam law (Spam Act 2003) requires unsubscribe to work
     * "with a single electronic communication" and not demand the user
     * sign in. The token in the URL carries a signed user_id + channel
     * + expiry; we verify the signature, flip the relevant pref off, and
     * show a confirmation page.
     *
     * Hitting the URL is the action - there's no separate Confirm form.
     * That's what "one-click" means.
     */
    public function unsubscribe()
    {
        $token  = (string)$this->request->getQuery('token');
        $parsed = \App\Service\UnsubscribeTokenService::verify($token);

        if ($parsed === null) {
            $this->set('ok', false);
            $this->set('reason', 'This unsubscribe link is invalid or has expired. If you keep receiving emails you don\'t want, contact admin@hearandsee.com.au.');
            $this->viewBuilder()->setTemplate('unsubscribe');
            return $this->render('unsubscribe');
        }

        $userId  = $parsed['user_id'];
        $channel = $parsed['channel'];

        // 'all' is the catch-all link in manual broadcasts: turn every
        // email channel off. Single-channel tokens flip just their one
        // pref so we don't accidentally mute alerts the user does want.
        $patch = match ($channel) {
            'weekly_digest', 'broadcast' => ['alert_weekly_digest' => false],
            'new_session_alerts'         => ['alert_new_releases' => false],
            'all'                        => [
                'alert_weekly_digest' => false,
                'alert_new_releases'  => false,
            ],
            default                      => [],
        };

        if ($patch !== []) {
            try {
                \App\Service\UserPreferenceService::save($userId, $patch);
            } catch (\Throwable $e) {
                \Cake\Log\Log::warning('Unsubscribe save failed for user ' . $userId . ': ' . $e->getMessage());
            }
        }

        $this->set('ok', true);
        $this->set('channel', $channel);
        $this->set('channelLabel', match ($channel) {
            'weekly_digest'      => 'the weekly digest',
            'new_session_alerts' => 'new-session alerts',
            'broadcast'          => 'broadcast emails from the Hear and See team',
            'all'                => 'all Hear and See email notifications',
            default              => 'this email category',
        });
        $this->viewBuilder()->setTemplate('unsubscribe');
        return $this->render('unsubscribe');
    }

    public function resetPassword(string $token)
    {
        $user = $this->Users->find()
            ->where([
                'password_reset_token' => $token,
                'password_reset_expires >=' => DateTime::now(),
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
     * Default alert switches for the dashboard UI only.
     *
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
     * @param \Cake\Http\Session $session
     * @return list<string>
     */
    private function readSavedSlugs($session, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $savedMoviesTable = FactoryLocator::get('Table')->get('UserSavedMovies');
            $rows = $savedMoviesTable->find()
                ->contain(['Movies'])
                ->where(['UserSavedMovies.user_id' => $userId])
                ->orderByDesc('UserSavedMovies.created')
                ->all()
                ->toList();

            $slugs = [];
            foreach ($rows as $row) {
                if (!empty($row->movie) && is_string($row->movie->slug) && $row->movie->slug !== '') {
                    $slugs[] = (string)$row->movie->slug;
                }
            }

            return array_values(array_unique($slugs));
        } catch (\Throwable) {
            // Safe fallback for users who saved movies before the database-backed table was added.
            $bucket = $this->readUserDashboardBucket($session, $userId);
            if ($bucket === null || !array_key_exists('savedSlugs', $bucket) || !is_array($bucket['savedSlugs'])) {
                return [];
            }

            return array_values(array_filter(
                $bucket['savedSlugs'],
                fn ($s) => is_string($s) && $this->isAllowedSavedSlug($s)
            ));
        }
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

        try {
            $moviesTable = FactoryLocator::get('Table')->get('Movies');
            $savedMoviesTable = FactoryLocator::get('Table')->get('UserSavedMovies');

            $movieRows = $moviesTable->find()
                ->select(['id', 'slug'])
                ->where(['slug IN' => $clean ?: ['__none__']])
                ->all()
                ->toList();

            $savedMoviesTable->deleteAll(['user_id' => $userId]);

            foreach ($movieRows as $movie) {
                $row = $savedMoviesTable->newEmptyEntity();
                $row->user_id = $userId;
                $row->movie_id = (int)$movie->id;
                $row->created = date('Y-m-d H:i:s');
                $row->modified = date('Y-m-d H:i:s');
                $savedMoviesTable->save($row);
            }
        } catch (\Throwable) {
            $this->mergeUserDashboardBucket($session, $userId, ['savedSlugs' => $clean]);
        }
    }

    /**
     * @param list<string> $slugs
     * @return list<array<string, mixed>>
     */
    private function buildSavedMoviesList(array $slugs): array
    {
        $out = [];
        foreach ($slugs as $slug) {
            if (!is_string($slug) || $slug === '') {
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

        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            return $movies->exists(['slug' => $slug]);
        } catch (\Throwable) {
            return false;
        }
    }

    private function savedMovieDisplayTitle(string $slug): string
    {
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            $row = $movies->find()
                ->select(['title'])
                ->where(['slug' => $slug])
                ->first();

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
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');

            $movie = $movies->find()
                ->where(['slug' => $slug])
                ->first();

            if (!$movie) {
                return null;
            }

            $poster = (new TmdbPosterService())->posterUrlOrPlaceholder(
                (string)($movie->title ?? ''),
                (string)($movie->poster_url ?? '')
            );

            $nextSession = $movieSessions->find()
                ->where([
                    'movie_id' => $movie->id,
                    'session_start >=' => date('Y-m-d H:i:s'),
                ])
                ->orderByAsc('session_start')
                ->first();

            $nextSessionText = 'See listings';
            if ($nextSession && !empty($nextSession->session_start)) {
                $dt = $nextSession->session_start instanceof DateTime
                    ? $nextSession->session_start
                    : new DateTime((string)$nextSession->session_start);
                $nextSessionText = $dt->format('D') . ' · ' . $dt->format('g:i A');
            }

            // Same OC+Subtitled-only filter as getRealUpcomingSessions -
            // the saved-movies grid surfaces caption-type badges per
            // title, so showing CC/AD/SS badges here would leak the
            // hidden caption types back into the dashboard.
            $captionTypes = $movieSessions->find()
                ->select(['caption_type'])
                ->where([
                    'movie_id' => $movie->id,
                    'session_start >=' => date('Y-m-d H:i:s'),
                    'OR' => [
                        ['caption_type LIKE' => '%Open Captions%'],
                        ['caption_type LIKE' => '%English Subtitles%'],
                    ],
                ])
                ->distinct(['caption_type'])
                ->all()
                ->extract('caption_type')
                ->filter()
                ->toList();

            if ($captionTypes === []) {
                $captionTypes = ['Accessible session'];
            }

            return [
                'slug' => (string)$movie->slug,
                'title' => (string)$movie->title,
                'poster' => $poster,
                'caption_types' => $captionTypes,
                'next_session' => $nextSessionText,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param list<string> $savedSlugs
     * @return list<array<string, mixed>>
     */
    private function getRealUpcomingSessions(array $savedSlugs = [], int $limit = 12): array
    {
        try {
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $moviesTable = FactoryLocator::get('Table')->get('Movies');

            // Per client (May 2026): only Open Captions + English Subtitles
            // are surfaced as user-facing caption types. CC / Audio
            // Description / Sensory Screening still get scraped + stored
            // but mustn't appear on the dashboard until Sharon/Ian flip
            // them back on. caption_type strings come from scrapers with
            // varying phrasings ("Open Captions", "OC", "English Subtitles",
            // "Subtitled") so we LIKE-match the substring.
            $query = $movieSessionsTable->find()
                ->contain(['Movies', 'CinemaSources'])
                ->where([
                    'MovieSessions.session_start >=' => date('Y-m-d H:i:s'),
                    'OR' => [
                        ['MovieSessions.caption_type LIKE' => '%Open Captions%'],
                        ['MovieSessions.caption_type LIKE' => '%English Subtitles%'],
                    ],
                ])
                ->orderByAsc('MovieSessions.session_start')
                ->limit($limit);

            if (!empty($savedSlugs)) {
                $movieIds = $moviesTable->find()
                    ->select(['id'])
                    ->where(['slug IN' => $savedSlugs])
                    ->all()
                    ->extract('id')
                    ->toList();

                if (!empty($movieIds)) {
                    $query->where(['MovieSessions.movie_id IN' => $movieIds]);
                } else {
                    return [];
                }
            }

            $rows = $query->all()->toList();
            $out = [];

            foreach ($rows as $row) {
                if (empty($row->movie)) {
                    continue;
                }

                $sessionStart = $row->session_start instanceof DateTime
                    ? $row->session_start
                    : new DateTime((string)$row->session_start);

                $today = date('Y-m-d');
                $tomorrow = date('Y-m-d', strtotime('+1 day'));
                $sessionDay = $sessionStart->format('Y-m-d');

                if ($sessionDay === $today) {
                    $dateLabel = 'Today';
                } elseif ($sessionDay === $tomorrow) {
                    $dateLabel = 'Tomorrow';
                } else {
                    $dateLabel = $sessionStart->format('l');
                }

                $poster = (new TmdbPosterService())->posterUrlOrPlaceholder(
                    (string)($row->movie->title ?? ''),
                    (string)($row->movie->poster_url ?? '')
                );

                $cinemaName = (string)($row->cinema_source->cinema_name ?? 'Unknown cinema');
                $suburbOrState = trim((string)($row->cinema_source->state_code ?? ''));
                if ($suburbOrState === '') {
                    $suburbOrState = 'Available location';
                }

                $out[] = [
                    'movie' => (string)$row->movie->title,
                    'slug' => (string)$row->movie->slug,
                    'poster' => $poster,
                    'date' => $dateLabel,
                    'time' => $sessionStart->format('g:i A'),
                    'cinema' => $cinemaName,
                    'suburb' => $suburbOrState,
                    'caption' => (string)($row->caption_type ?? ''),
                    'booking_url' => (string)($row->booking_url ?? ''),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildFavouriteCinemasList(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $favouritesTable = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');

            $favouriteRows = $favouritesTable->find()
                ->select(['cinema_source_id', 'created'])
                ->where(['user_id' => $userId])
                ->orderByDesc('created')
                ->all()
                ->toList();

            $ids = [];
            foreach ($favouriteRows as $row) {
                $ids[] = (int)$row->cinema_source_id;
            }

            $ids = array_values(array_unique(array_filter($ids)));
            if ($ids === []) {
                return [];
            }

            $cinemaRows = $cinemaSourcesTable->find()
                ->where(['id IN' => $ids])
                ->orderByAsc('chain')
                ->orderByAsc('cinema_name')
                ->all()
                ->toList();

            $out = [];
            foreach ($cinemaRows as $row) {
                $location = trim((string)($row->address ?? ''));
                $state = trim((string)($row->state_code ?? ''));
                if ($state !== '') {
                    $location = $location !== '' ? $location . ', ' . $state : $state;
                }

                $out[] = [
                    'id' => (int)$row->id,
                    'chain' => (string)($row->chain ?? ''),
                    'name' => (string)($row->cinema_name ?? $row->cinema ?? 'Cinema'),
                    'location' => $location,
                    'url' => (string)($row->cinema_url ?? ''),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    private function isAllowedCinemaSourceId(int $cinemaSourceId): bool
    {
        if ($cinemaSourceId <= 0) {
            return false;
        }

        try {
            $cinemaSources = FactoryLocator::get('Table')->get('CinemaSources');
            return $cinemaSources->exists([
                'id' => $cinemaSourceId,
                'is_active' => true,
            ]);
        } catch (\Throwable) {
            return false;
        }
    }

    private function cinemaDisplayName(int $cinemaSourceId): string
    {
        try {
            $cinemaSources = FactoryLocator::get('Table')->get('CinemaSources');
            $row = $cinemaSources->find()
                ->select(['cinema_name', 'cinema'])
                ->where(['id' => $cinemaSourceId])
                ->first();

            if ($row) {
                return (string)($row->cinema_name ?? $row->cinema ?? 'Cinema');
            }
        } catch (\Throwable) {
        }

        return 'Cinema';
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
     * Checks whether a forgot-password request should be limited.
     *
     * Limits are intentionally based on hashed email/IP values so raw reset
     * request identifiers are not stored in the database.
     *
     * @return array<string, mixed>
     */
    private function passwordResetRateLimitStatus(string $email): array
    {
        try {
            $eventsTable = FactoryLocator::get('Table')->get('UserSecurityEvents');
            $now = DateTime::now();
            $ipHash = $this->passwordResetIpHash();
            $emailHash = $email !== '' ? $this->passwordResetEmailHash($email) : null;

            if ($ipHash !== null) {
                $ipCount = $eventsTable->find()
                    ->where([
                        'event_type' => 'password_reset_request',
                        'ip_hash' => $ipHash,
                        'created >=' => $now->subMinutes(self::PASSWORD_RESET_IP_WINDOW_MINUTES),
                    ])
                    ->count();

                if ($ipCount >= self::PASSWORD_RESET_IP_LIMIT) {
                    return [
                        'limited' => true,
                        'reason' => 'too_many_requests_from_ip',
                    ];
                }
            }

            if ($emailHash !== null) {
                $shortEmailCount = $eventsTable->find()
                    ->where([
                        'event_type' => 'password_reset_request',
                        'email_hash' => $emailHash,
                        'created >=' => $now->subMinutes(self::PASSWORD_RESET_EMAIL_SHORT_WINDOW_MINUTES),
                    ])
                    ->count();

                if ($shortEmailCount >= self::PASSWORD_RESET_EMAIL_SHORT_LIMIT) {
                    return [
                        'limited' => true,
                        'reason' => 'too_many_requests_for_email_short_window',
                    ];
                }

                $dailyEmailCount = $eventsTable->find()
                    ->where([
                        'event_type' => 'password_reset_request',
                        'email_hash' => $emailHash,
                        'created >=' => $now->subHours(self::PASSWORD_RESET_EMAIL_DAILY_WINDOW_HOURS),
                    ])
                    ->count();

                if ($dailyEmailCount >= self::PASSWORD_RESET_EMAIL_DAILY_LIMIT) {
                    return [
                        'limited' => true,
                        'reason' => 'too_many_requests_for_email_daily_window',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Password reset rate limit check failed: ' . $e->getMessage(), [
                'scope' => ['email', 'password_reset', 'rate_limit'],
            ]);

            // If the rate-limit table has not been imported yet, do not break
            // password reset. The SQL update must still be applied for real protection.
            return ['limited' => false, 'reason' => 'rate_limit_check_unavailable'];
        }

        return ['limited' => false, 'reason' => 'allowed'];
    }

    private function recordPasswordResetRequest(string $email, ?int $userId, string $status, ?string $reason = null): void
    {
        try {
            $eventsTable = FactoryLocator::get('Table')->get('UserSecurityEvents');
            $now = DateTime::now();

            $row = $eventsTable->newEmptyEntity();
            $row->event_type = 'password_reset_request';
            $row->user_id = $userId;
            $row->email_hash = $email !== '' ? $this->passwordResetEmailHash($email) : null;
            $row->ip_hash = $this->passwordResetIpHash();
            $row->status = $status;
            $row->reason = $reason;
            $row->created = $now;
            $row->modified = $now;

            $eventsTable->save($row, ['checkRules' => false]);
        } catch (\Throwable $e) {
            Log::warning('Password reset rate-limit log failed: ' . $e->getMessage(), [
                'scope' => ['email', 'password_reset', 'rate_limit'],
            ]);
        }
    }

    private function passwordResetEmailHash(string $email): string
    {
        return hash('sha256', strtolower(trim($email)) . '|' . (string)Configure::read('Security.salt'));
    }

    private function passwordResetIpHash(): ?string
    {
        $ip = trim((string)$this->request->clientIp());
        if ($ip === '') {
            return null;
        }

        return hash('sha256', $ip . '|' . (string)Configure::read('Security.salt'));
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
        } catch (\Throwable) {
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
            $recentUsers = $this->Users->find()
                ->orderByDesc('created')
                ->limit(2)
                ->all()
                ->toList();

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
