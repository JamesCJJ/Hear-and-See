<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * change-request queue for the B2B portal. Cinema operators submit
 * proposed edits (csv/xlsx upload) and an admin reviews + approves or
 * rejects them. Until approved, nothing touches the live cinemas or
 * MovieSessions rows.
 *
 *   user_id          who submitted (FK -> users.id)
 *   cinema_source_id which cinema the change applies to (FK -> cinema_sources.id)
 *   entity_type      'cinemas' | 'sessions' (more later if needed)
 *   payload          json blob of the proposed rows. Shape mirrors what
 *                    the matching /api/b2b/{entity} read endpoints return,
 *                    one entry per row to upsert / delete.
 *   summary          short text we generate at submit time ("4 inserts, 2 updates")
 *                    so admins can scan the queue without opening every one.
 *   status           pending | approved | rejected
 *   admin_note       reason text when rejected, optional on approve
 *   reviewed_by      admin user_id, null until reviewed
 *   reviewed_at      timestamp, null until reviewed
 */
class CreateB2bChangeRequests extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('b2b_change_requests')) {
            return;
        }

        $this->table('b2b_change_requests')
            ->addColumn('user_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('cinema_source_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('entity_type', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('payload', 'text', ['null' => false, 'limit' => \Phinx\Db\Adapter\MysqlAdapter::TEXT_LONG])
            ->addColumn('summary', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('status', 'string', ['limit' => 16, 'default' => 'pending', 'null' => false])
            ->addColumn('admin_note', 'text', ['null' => true, 'default' => null])
            ->addColumn('reviewed_by', 'integer', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('reviewed_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addColumn('modified', 'datetime', ['null' => false])
            ->addIndex(['cinema_source_id', 'status'], ['name' => 'idx_b2bcr_cinema_status'])
            ->addIndex(['status'], ['name' => 'idx_b2bcr_status'])
            ->create();
    }
}
