<?php
declare(strict_types=1);

namespace App\Mailer;

use Cake\Mailer\Mailer;

class UserNotificationMailer extends Mailer
{
    /**
     * Send a password reset link to a user.
     *
     * @param mixed $user User entity with name/email fields.
     */
    public function passwordReset($user, string $resetUrl): void
    {
        $name = trim((string)($user->name ?? ''));
        $email = trim((string)($user->email ?? ''));

        $this->viewBuilder()
            ->setTemplate('password_reset')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo([$email => ($name !== '' ? $name : $email)])
            ->setSubject('Reset your Hear and See password')
            ->setViewVars([
                'name' => $name !== '' ? $name : 'there',
                'resetUrl' => $resetUrl,
                'expiresText' => '1 hour',
            ]);
    }

    /**
     * Send a copy/confirmation to the user after the contact form is submitted.
     *
     * @param array<string, string> $data
     */
    public function contactConfirmation(array $data): void
    {
        $name = trim((string)($data['name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $subject = trim((string)($data['subject'] ?? ''));

        $this->viewBuilder()
            ->setTemplate('contact_confirmation')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo([$email => ($name !== '' ? $name : $email)])
            ->setSubject('We received your Hear and See message')
            ->setViewVars([
                'name' => $name !== '' ? $name : 'there',
                'email' => $email,
                'subject' => $subject,
                'message' => (string)($data['message'] ?? ''),
            ]);
    }

    /**
     * Send a weekly digest of matching captioned sessions.
     *
     * @param mixed $user User entity with name/email fields.
     * @param list<array<string, mixed>> $items
     * @param list<array<string, mixed>> $favouriteCinemas
     * @param array<string, mixed> $preferences
     */
    public function weeklyDigest($user, array $items, array $favouriteCinemas, array $preferences, string $weekLabel): void
    {
        $name = trim((string)($user->name ?? ''));
        $email = trim((string)($user->email ?? ''));

        $this->viewBuilder()
            ->setTemplate('weekly_digest')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo([$email => ($name !== '' ? $name : $email)])
            ->setSubject('Your Hear and See weekly captioned sessions digest')
            ->setViewVars([
                'name' => $name !== '' ? $name : 'there',
                'items' => $items,
                'favouriteCinemas' => $favouriteCinemas,
                'preferences' => $preferences,
                'weekLabel' => $weekLabel,
            ]);
    }

    /**
     * Send alerts for new matching captioned sessions.
     *
     * @param mixed $user User entity with name/email fields.
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $preferences
     */
    public function newSessionAlerts($user, array $items, array $preferences): void
    {
        $name = trim((string)($user->name ?? ''));
        $email = trim((string)($user->email ?? ''));
        $count = count($items);

        $this->viewBuilder()
            ->setTemplate('new_session_alerts')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo([$email => ($name !== '' ? $name : $email)])
            ->setSubject($count . ' new Hear and See captioned ' . ($count === 1 ? 'session' : 'sessions'))
            ->setViewVars([
                'name' => $name !== '' ? $name : 'there',
                'items' => $items,
                'preferences' => $preferences,
            ]);
    }
}
