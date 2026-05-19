<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Adds users.current_session_id for single-session-per-account enforcement.
 *
 * Team feedback: two devices could log into the same account at the same
 * time and the second login froze the UI mid-state (header showed both
 * "My account" AND "Sign in"). The freeze was a side effect of session
 * write contention between two concurrent active sessions for the same
 * user.
 *
 * Fix: on login we stamp the new Cake session id onto users.current_session_id.
 * Every authenticated request compares the current session's id against the
 * DB value; mismatch -> session destroyed, /api/me reports unauthenticated.
 * Net effect: the OLDER login is silently logged out on its next request.
 */
class AddCurrentSessionIdToUsers extends AbstractMigration
{
    public function change(): void
    {
        $t = $this->table('users');
        if (!$t->hasColumn('current_session_id')) {
            // Cake's session ids are 40 hex chars by default (see sessions.id
            // in the existing schema — char(40) primary key).
            $t->addColumn('current_session_id', 'string', [
                'limit'   => 40,
                'null'    => true,
                'default' => null,
                'after'   => 'password_reset_expires',
            ]);
            $t->update();
        }
    }
}
