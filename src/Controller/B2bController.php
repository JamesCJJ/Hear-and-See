<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\FactoryLocator;
use Cake\Http\Exception\NotFoundException;

/**
 * B2B operator views. Same role as AdminController but scoped to the
 * logged-in operator's cinema. Mirrors the AdminController pattern of
 * Cake-rendered HTML templates embedded in the WP shell via iframe -
 * keeps the data-rendering server-side instead of client-side JS.
 *
 * Routes that hit this controller (set in config/routes.php):
 *   /b2b/cinemas-table   -> cinemasTable() -> templates/B2b/cinemas_table.php
 *   /b2b/sessions-table  -> sessionsTable() -> templates/B2b/sessions_table.php
 *
 * The .json data endpoints these templates query live on ApiController
 * (/api/b2b/cinemas, /api/b2b/sessions) - kept there because the WP
 * portal overview cards also use them. One source of truth per dataset.
 */
class B2bController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
    }

    /**
     * Same shape as AdminController::requireAdmin: returns the auth user
     * array, or redirects + exit if the visitor is not an approved cinema
     * operator. View-level guard for HTML pages (cf. ApiController's JSON
     * variant which returns a Response).
     */
    private function requireB2b(): array
    {
        $authUser = (array)$this->request->getSession()->read('Auth.user');
        if (empty($authUser['id'])) {
            $this->Flash->error('Please log in to access the B2B portal.');
            $response = $this->redirect(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login', 'scope' => 'b2b']]);
            (new \Cake\Http\ResponseEmitter())->emit($response);
            exit;
        }
        if (($authUser['role'] ?? '') !== 'cinema') {
            $this->Flash->error('Cinema operator access only.');
            $response = $this->redirect(['controller' => 'Users', 'action' => 'dashboard']);
            (new \Cake\Http\ResponseEmitter())->emit($response);
            exit;
        }
        if (($authUser['status'] ?? '') !== 'active') {
            $this->Flash->error('Your account is still being reviewed.');
            $response = $this->redirect(['controller' => 'Users', 'action' => 'auth']);
            (new \Cake\Http\ResponseEmitter())->emit($response);
            exit;
        }
        if (empty($authUser['cinema_source_id'])) {
            $this->Flash->error('No cinema linked to this account. Contact support.');
            $response = $this->redirect(['controller' => 'Users', 'action' => 'auth']);
            (new \Cake\Http\ResponseEmitter())->emit($response);
            exit;
        }
        return $authUser;
    }

    public function cinemasTable(): void
    {
        $this->requireB2b();
    }

    public function sessionsTable(): void
    {
        $this->requireB2b();
    }
}
