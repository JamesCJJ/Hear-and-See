<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Customer alert emails plumbing the team already partly wrote.
 *
 *  - user_preferences: rename weekly_digest -> alert_weekly_digest and
 *    new_releases -> alert_new_releases so the column names match what
 *    UserPreferenceService::read and the Send*EmailsCommand already
 *    expect. (Without this both commands query columns that don't
 *    exist and silently return zero rows.)
 *
 *  - user_email_logs: dedupe / audit table the EmailNotificationService
 *    writes to so the weekly digest doesn't double-send and we have a
 *    trail of what went out.
 */
class AddCustomerAlertsPlumbing extends AbstractMigration
{
    public function change(): void
    {
        $up = $this->table('user_preferences');
        if ($up->hasColumn('weekly_digest') && !$up->hasColumn('alert_weekly_digest')) {
            $up->renameColumn('weekly_digest', 'alert_weekly_digest')->update();
        }
        if ($up->hasColumn('new_releases') && !$up->hasColumn('alert_new_releases')) {
            $this->table('user_preferences')->renameColumn('new_releases', 'alert_new_releases')->update();
        }

        if (!$this->hasTable('user_email_logs')) {
            $this->table('user_email_logs')
                ->addColumn('user_id', 'integer', ['signed' => false, 'null' => true, 'default' => null])
                ->addColumn('email_type', 'string', ['limit' => 40, 'null' => false])
                ->addColumn('fingerprint', 'string', ['limit' => 100, 'null' => false])
                ->addColumn('recipient_email', 'string', ['limit' => 255, 'null' => false])
                ->addColumn('subject', 'string', ['limit' => 255, 'null' => true, 'default' => null])
                ->addColumn('status', 'string', ['limit' => 20, 'default' => 'sent', 'null' => false])
                ->addColumn('error_message', 'text', ['null' => true, 'default' => null])
                ->addColumn('sent_at', 'datetime', ['null' => true, 'default' => null])
                ->addColumn('created', 'datetime', ['null' => true, 'default' => null])
                ->addColumn('modified', 'datetime', ['null' => true, 'default' => null])
                ->addIndex(['user_id', 'email_type', 'fingerprint'], ['name' => 'idx_uel_user_type_fp'])
                ->addIndex(['email_type', 'status'], ['name' => 'idx_uel_type_status'])
                ->create();
        }
    }
}
