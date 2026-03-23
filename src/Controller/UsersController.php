<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Routing\Router;
use Cake\I18n\FrozenTime;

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
                $user = $this->Users->patchEntity($user, $this->request->getData());

                if ($this->Users->save($user)) {
                    $session = $this->request->getSession();
                    $session->write('Auth.user', [
                        'id' => $user->id,
                        'email' => $user->email,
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

                $user = $this->Users->find()
                    ->where(['email' => $email])
                    ->first();

                if ($user && password_verify($password, (string)$user->password)) {
                    $session = $this->request->getSession();
                    $session->write('Auth.user', [
                        'id' => $user->id,
                        'email' => $user->email,
                    ]);

                    $this->Flash->success('Logged in successfully.');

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
        return $this->redirect(['action' => 'auth', '?' => ['mode' => 'register']]);
    }

    public function login()
    {
        return $this->redirect(['action' => 'auth', '?' => ['mode' => 'login']]);
    }

    public function logout()
    {
        $session = $this->request->getSession();
        $session->delete('Auth.user');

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

        $this->set('authUser', $authUser);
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
}

