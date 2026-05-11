<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Adds the PRIMARY KEY + AUTO_INCREMENT to cinema_sources.id and a
 * unique key on (chain, cinema_name). The schema dump shipped without
 * either, so every insert via CakePHP failed before this migration.
 *
 * Idempotent: skips columns / indexes that already exist.
 */
class AddIncrementsToCinemaSources extends AbstractMigration
{
    public function up(): void
    {
        $hasPk = $this->fetchAll(
            "SELECT COUNT(*) AS c FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'cinema_sources'
             AND index_name = 'PRIMARY'"
        )[0]['c'] ?? 0;
        if (!$hasPk) {
            $this->execute("ALTER TABLE cinema_sources ADD PRIMARY KEY (id), MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT");
        }

        $hasUniq = $this->fetchAll(
            "SELECT COUNT(*) AS c FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'cinema_sources'
             AND index_name = 'uniq_chain_name'"
        )[0]['c'] ?? 0;
        if (!$hasUniq) {
            $this->execute("ALTER TABLE cinema_sources ADD UNIQUE KEY uniq_chain_name (chain, cinema_name)");
        }
    }

    public function down(): void
    {
        $this->execute("ALTER TABLE cinema_sources DROP INDEX uniq_chain_name");
        $this->execute("ALTER TABLE cinema_sources MODIFY id INT(10) UNSIGNED NOT NULL");
        $this->execute("ALTER TABLE cinema_sources DROP PRIMARY KEY");
    }
}
