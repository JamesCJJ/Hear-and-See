<?php
declare(strict_types=1);

/**
 * CakePHP(tm): Rapid Development Framework (https://cakephp.org)
 */
namespace App\Controller;

use App\Service\UserPreferenceService;
use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Event\EventInterface;

/**
 * Application Controller
 */
class AppController extends Controller
{
    /**
     * Initialization hook method.
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers.html#the-app-controller
         */
        //$this->loadComponent('FormProtection');
    }

    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);

        // Single-session-per-user enforcement (writer side lives in
        // ApiController::login and UsersController::auth). If a newer
        // login on a different device has rotated this user's
        // current_session_id, this older session is now stale — kill
        // it before rendering so the displaced user isn't shown
        // someone else's dashboard / settings / etc.
        $session  = $this->request->getSession();
        $authUser = $session->read('Auth.user');
        if (!empty($authUser['id'])) {
            try {
                $row = \Cake\Datasource\FactoryLocator::get('Table')->get('Users')->find()
                    ->select(['current_session_id'])
                    ->where(['id' => (int)$authUser['id']])
                    ->disableHydration()
                    ->first();
                $stored = $row['current_session_id'] ?? null;
                if ($stored !== null && $stored !== '' && $stored !== $session->id()) {
                    $session->destroy();
                    $authUser = null;
                }
            } catch (\Throwable) {
                // DB hiccup — fall through with the existing session
                // intact rather than locking the user out.
            }
        }

        // Switch to the bare layout when this request was loaded
        // inside a WP iframe slot (?embed=1). Sticky across redirects:
        // we set a session flag so the layout choice persists through
        // a POST -> 302 -> GET chain (form submit on /admin/sessions/edit
        // would otherwise land on /admin/sessions without ?embed=1 and
        // render full chrome, blowing up the iframe).
        $qEmbed  = $this->request->getQuery('embed');
        if ($qEmbed === '1') {
            $session->write('Embed.layout', true);
        } elseif ($qEmbed === '0') {
            $session->delete('Embed.layout');
        }
        if ($session->read('Embed.layout')) {
            $this->viewBuilder()->setLayout('embed');
        }

        $authUser = $this->request->getSession()->read('Auth.user');
        $layoutPreferences = UserPreferenceService::defaults();

        if (!empty($authUser['id'])) {
            $layoutPreferences = UserPreferenceService::read((int)$authUser['id']);
        }

        $currentUserSavedMovieSlugs = [];
        if (!empty($authUser['id'])) {
            try {
                $savedMoviesTable = \Cake\Datasource\FactoryLocator::get('Table')->get('UserSavedMovies');
                $rows = $savedMoviesTable->find()
                    ->contain(['Movies'])
                    ->where(['UserSavedMovies.user_id' => (int)$authUser['id']])
                    ->all()
                    ->toList();

                foreach ($rows as $row) {
                    if (!empty($row->movie) && is_string($row->movie->slug) && $row->movie->slug !== '') {
                        $currentUserSavedMovieSlugs[] = (string)$row->movie->slug;
                    }
                }
            } catch (\Throwable) {
                $dashboardBuckets = $this->request->getSession()->read('Dashboard');
                $userBucket = is_array($dashboardBuckets)
                    ? ($dashboardBuckets[(int)$authUser['id']] ?? [])
                    : [];

                if (is_array($userBucket) && !empty($userBucket['savedSlugs']) && is_array($userBucket['savedSlugs'])) {
                    $currentUserSavedMovieSlugs = array_values(array_filter(
                        $userBucket['savedSlugs'],
                        fn ($slug) => is_string($slug) && $slug !== ''
                    ));
                }
            }
        }

        $this->set('layoutPreferences', $layoutPreferences);
        $this->set('currentUserSavedMovieSlugs', $currentUserSavedMovieSlugs);
    }

    /**
     * Verify Google reCAPTCHA v2 response token.
     */
    protected function verifyRecaptchaResponse(string $token): bool
    {
        $secret = (string)Configure::read('Recaptcha.secretKey', '');

        if ($secret === '' || $secret === 'YOUR_RECAPTCHA_SECRET_KEY') {
            return true;
        }

        if ($token === '') {
            return false;
        }

        $response = @file_get_contents(
            'https://www.google.com/recaptcha/api/siteverify?secret='
            . urlencode($secret)
            . '&response=' . urlencode($token)
        );

        if ($response === false) {
            return false;
        }

        $data = json_decode($response, true);

        return !empty($data['success']);
    }
}
