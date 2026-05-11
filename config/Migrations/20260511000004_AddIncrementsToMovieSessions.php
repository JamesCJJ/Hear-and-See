<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class AddIncrementsToMovieSessions extends AbstractMigration
{
    public function up(): void
    {
        $hasPk = $this->fetchAll(
            "SELECT COUNT(*) AS c FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'movie_sessions' AND index_name = 'PRIMARY'"
        )[0]['c'] ?? 0;
        if (!$hasPk) {
            $this->execute("ALTER TABLE movie_sessions ADD PRIMARY KEY (id), MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");
        }
    }

    public function down(): void
    {
        $this->execute("ALTER TABLE movie_sessions MODIFY id INT(10) UNSIGNED NOT NULL");
        $this->execute("ALTER TABLE movie_sessions DROP PRIMARY KEY");
    }
}
