<?php
declare(strict_types=1);

namespace App\Mailer;

use Cake\Mailer\Mailer;

class ContactMailer extends Mailer
{
    /**
     * Send a contact form message to the site admin.
     *
     * @param array<string, string> $data Must include _admin_to, name, email, subject, message; optional phone.
     */
    public function inquiry(array $data): void
    {
        $adminTo = trim((string)($data['_admin_to'] ?? ''));
        $viewData = $data;

        unset($viewData['_admin_to']);

        $this->viewBuilder()
            ->setTemplate('contact')
            ->setLayout('default');

        $this
            ->setEmailFormat('both')
            ->setTo($adminTo)
            ->setReplyTo(
                [(string)$viewData['email'] => (string)($viewData['name'] ?? $viewData['email'])]
            )
            ->setSubject('[Hear and See - Contact] ' . (string)$viewData['subject'])
            ->setViewVars($viewData);
    }
}
