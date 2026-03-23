<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;

use Cake\Controller\Controller;
use Cake\Core\Configure;

/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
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
