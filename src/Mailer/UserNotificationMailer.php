<?php
declare(strict_types=1);

namespace App\Mailer;

use App\Service\UnsubscribeTokenService;
use Cake\Core\Configure;
use Cake\Mailer\Mailer;

class UserNotificationMailer extends Mailer
{
    /**
     * Build the public one-click unsubscribe URL for a given user + channel.
     * Returns an absolute https URL based on App.fullBaseUrl so the link
     * works regardless of which host rendered the email.
     */
    private function unsubscribeUrl(int $userId, string $channel): string
    {
        $token = UnsubscribeTokenService::generate($userId, $channel);
        $base  = rtrim((string)Configure::read('App.fullBaseUrl'), '/');
        if ($base === '') {
            $base = 'https://hearandsee.oogabooga.cloud';
        }
        return $base . '/unsubscribe?token=' . $token;
    }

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
        $name  = trim((string)($user->name ?? ''));
        $email = trim((string)($user->email ?? ''));
        $userId = (int)($user->id ?? 0);

        $this->viewBuilder()
            ->setTemplate('weekly_digest')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo([$email => ($name !== '' ? $name : $email)])
            ->setSubject('Your Hear and See weekly captioned sessions digest')
            ->setViewVars([
                'name'             => $name !== '' ? $name : 'there',
                'items'            => $items,
                'favouriteCinemas' => $favouriteCinemas,
                'preferences'      => $preferences,
                'weekLabel'        => $weekLabel,
                // Legal req: every digest carries a one-click unsubscribe.
                'unsubscribeUrl'   => $userId > 0 ? $this->unsubscribeUrl($userId, 'weekly_digest') : null,
            ]);
    }

    /**
     * Manually-composed broadcast Sharon sends to all weekly-digest
     * subscribers. Plain-text body is converted: blank line -> paragraph,
     * single newline -> <br>.
     *
     * @param mixed $user User entity with id/name/email.
     */
    public function manualBroadcast($user, string $subject, string $plainBody): void
    {
        $name   = trim((string)($user->name ?? ''));
        $email  = trim((string)($user->email ?? ''));
        $userId = (int)($user->id ?? 0);

        $bodyHtml = $this->plainToHtml($plainBody);

        $this->viewBuilder()
            ->setTemplate('manual_broadcast')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo([$email => ($name !== '' ? $name : $email)])
            ->setSubject($subject !== '' ? $subject : 'A message from Hear and See')
            ->setViewVars([
                'name'           => $name !== '' ? $name : 'there',
                'subject'        => $subject,
                'bodyHtml'       => $bodyHtml,
                'bodyPlain'      => $plainBody,
                // Broadcasts ride on the digest-subscriber list, so the
                // unsubscribe link mutes the weekly digest channel.
                'unsubscribeUrl' => $userId > 0 ? $this->unsubscribeUrl($userId, 'broadcast') : null,
            ]);
    }

    /**
     * Tiny plain-text → HTML converter. Blank line splits paragraphs,
     * single newline becomes <br>. Escapes the body so a stray < in
     * Sharon's message doesn't break the email.
     */
    private function plainToHtml(string $plain): string
    {
        $plain = trim($plain);
        if ($plain === '') return '';
        $paragraphs = preg_split('/\R\R+/', $plain) ?: [$plain];
        $out = [];
        foreach ($paragraphs as $p) {
            $escaped = htmlspecialchars($p, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $escaped = nl2br($escaped, false);
            $out[]   = '<p style="margin:0 0 12px;">' . $escaped . '</p>';
        }
        return implode("\n", $out);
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
