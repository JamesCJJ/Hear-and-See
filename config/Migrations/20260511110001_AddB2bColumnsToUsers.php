<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Adds B2B-specific columns to the users table:
 *  - status: 'active' for customers/admins; 'pending' for cinema applicants
 *  - abn: Australian Business Number (cinema sign-ups only)
 *  - cinema_source_id: FK to cinema_sources, set on approval
 */
class AddB2bColumnsToUsers extends AbstractMigration
{
    public function change(): void
    {
        $t = $this->table('users');
        if (!$t->hasColumn('status')) {
            $t->addColumn('status', 'string', [
                'limit' => 20, 'default' => 'active', 'null' => false, 'after' => 'role',
            ]);
        }
        if (!$t->hasColumn('abn')) {
            $t->addColumn('abn', 'string', [
                'limit' => 14, 'null' => true, 'default' => null, 'after' => 'status',
            ]);
        }
        if (!$t->hasColumn('cinema_source_id')) {
            $t->addColumn('cinema_source_id', 'integer', [
                'signed' => false, 'null' => true, 'default' => null, 'after' => 'abn',
            ]);
        }
        $t->update();
    }
}
