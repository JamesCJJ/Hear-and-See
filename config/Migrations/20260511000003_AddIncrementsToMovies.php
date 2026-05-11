<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class AddIncrementsToMovies extends AbstractMigration
{
    public function up(): void
    {
        $hasPk = $this->fetchAll(
            "SELECT COUNT(*) AS c FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'movies' AND index_name = 'PRIMARY'"
        )[0]['c'] ?? 0;
        if (!$hasPk) {
            $this->execute("ALTER TABLE movies ADD PRIMARY KEY (id), MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");
        }

        $hasUniq = $this->fetchAll(
            "SELECT COUNT(*) AS c FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'movies' AND index_name = 'uniq_chain_slug'"
        )[0]['c'] ?? 0;
        if (!$hasUniq) {
            $this->execute("ALTER TABLE movies ADD UNIQUE KEY uniq_chain_slug (source_chain, slug)");
        }
    }

    public function down(): void
    {
        $this->execute("ALTER TABLE movies DROP INDEX uniq_chain_slug");
        $this->execute("ALTER TABLE movies MODIFY id INT(10) UNSIGNED NOT NULL");
        $this->execute("ALTER TABLE movies DROP PRIMARY KEY");
    }
}
