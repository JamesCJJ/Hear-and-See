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

        // Switch to the bare layout when this request was loaded
        // inside a WP iframe slot (?embed=1).
        if ($this->request->getQuery('embed') === '1') {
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

        // Cloudflare Turnstile siteverify (drop-in for reCAPTCHA — same
        // request shape, same {success: bool} response). Swap the URL
        // back when we move to Google reCAPTCHA proper.
        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query(['secret' => $secret, 'response' => $token]),
            'timeout' => 5,
        ]]);
        $response = @file_get_contents(
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            false,
            $ctx
        );

        if ($response === false) {
            return false;
        }

        $data = json_decode($response, true);

        return !empty($data['success']);
    }
}
