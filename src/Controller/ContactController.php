<?php
declare(strict_types=1);

namespace App\Controller;

use App\Mailer\ContactMailer;
use App\Mailer\UserNotificationMailer;
use Cake\Core\Configure;
use Cake\Log\Log;

class ContactController extends AppController
{
    public function index()
    {
        $errors = [];
        $data = [];

        if (!$this->request->is('post')) {
            $this->set(compact('errors', 'data'));

            return;
        }

        $data = $this->request->getData();
        $errors = $this->validateContact($data);

        if (!$this->verifyRecaptchaResponse((string)($data['g-recaptcha-response'] ?? ''))) {
            $errors['recaptcha'] = ['Please complete the reCAPTCHA.'];
        }

        if ($errors === []) {
            $adminEmail = trim((string)Configure::read('Contact.adminEmail', ''));

            $payload = [
                'name' => trim((string)($data['name'] ?? '')),
                'email' => trim((string)($data['email'] ?? '')),
                'phone' => trim((string)($data['phone'] ?? '')),
                'subject' => trim((string)($data['subject'] ?? '')),
                'message' => trim((string)($data['message'] ?? '')),
            ];

            if ($adminEmail === '') {
                Log::info(
                    'Contact form (set Contact.adminEmail in config to send email): '
                    . json_encode($payload),
                    ['scope' => ['contact']]
                );
                $this->Flash->success(
                    'Thank you. Your message has been received. We will get back to you soon.'
                );

                return $this->redirect(['action' => 'index']);
            }

            $payload['_admin_to'] = $adminEmail;

            try {
                $mailer = new ContactMailer('default');
                $mailer->send('inquiry', [$payload]);

                try {
                    (new UserNotificationMailer('default'))->send('contactConfirmation', [$payload]);
                } catch (\Throwable $confirmationError) {
                    Log::warning('Contact confirmation email failed: ' . $confirmationError->getMessage(), [
                        'scope' => ['contact', 'email'],
                    ]);
                }

                $this->Flash->success(
                    'Thank you. Your message has been sent. We will get back to you soon.'
                );
            } catch (\Throwable $e) {
                Log::warning('Contact email failed: ' . $e->getMessage(), ['scope' => ['contact']]);
                Log::info('Contact submission (logged): ' . json_encode($payload), ['scope' => ['contact']]);
                $this->Flash->success(
                    'Thank you. Your message has been received. We will get back to you soon.'
                );
            }

            return $this->redirect(['action' => 'index']);
        }

        $this->set(compact('errors', 'data'));
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, list<string>>
     */
    private function validateContact(array $data): array
    {
        $errors = [];

        $name = trim((string)($data['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = ['Please enter your name.'];
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = ['Name is too long.'];
        }

        $email = trim((string)($data['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Please enter a valid email address.'];
        }

        $subject = trim((string)($data['subject'] ?? ''));
        if ($subject === '') {
            $errors['subject'] = ['Please enter a subject.'];
        } elseif (mb_strlen($subject) > 200) {
            $errors['subject'] = ['Subject is too long.'];
        }

        $message = trim((string)($data['message'] ?? ''));
        if ($message === '') {
            $errors['message'] = ['Please enter your message.'];
        } elseif (mb_strlen($message) < 10) {
            $errors['message'] = ['Please enter at least 10 characters.'];
        } elseif (mb_strlen($message) > 5000) {
            $errors['message'] = ['Message is too long (max 5000 characters).'];
        }

        $phone = trim((string)($data['phone'] ?? ''));
        if ($phone !== '' && mb_strlen($phone) > 40) {
            $errors['phone'] = ['Phone number is too long.'];
        }

        return $errors;
    }
}
