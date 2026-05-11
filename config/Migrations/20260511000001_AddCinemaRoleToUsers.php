<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Extends users.role enum to accept the new 'cinema' value used by the
 * B2B portal. Existing rows keep their current role.
 */
class AddCinemaRoleToUsers extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("ALTER TABLE users MODIFY role ENUM('user','admin','cinema') NOT NULL DEFAULT 'user'");
    }

    public function down(): void
    {
        $this->execute("UPDATE users SET role = 'user' WHERE role = 'cinema'");
        $this->execute("ALTER TABLE users MODIFY role ENUM('user','admin') NOT NULL DEFAULT 'user'");
    }
}
