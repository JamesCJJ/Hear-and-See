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

    public function login(): ?Response
    {
        if (!$this->request->is('post')) {
            return $this->json(405, ['ok' => false, 'error' => 'Method not allowed']);
        }

        $email    = trim((string)$this->request->getData('email', ''));
        $password = (string)$this->request->getData('password', '');

        if ($email === '' || $password === '') {
            return $this->json(400, ['ok' => false, 'error' => 'email and password required']);
        }

        $user = FactoryLocator::get('Table')->get('Users')
            ->find()->where(['email' => $email])->first();

        if (!$user || !password_verify($password, (string)$user->password)) {
            return $this->json(401, ['ok' => false, 'error' => 'Invalid email or password']);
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

        $titlesCount = $ms->find()
            ->where(['session_date >=' => $today, 'session_date <=' => $monthEnd])
            ->select(['movie_id'])
            ->distinct(['movie_id'])
            ->count();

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
