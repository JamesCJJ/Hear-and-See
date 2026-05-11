<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class CreateUserPreferences extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('user_preferences')) {
            return;
        }
        $this->table('user_preferences', ['signed' => false])
            ->addColumn('user_id', 'integer', ['signed' => false])
            ->addColumn('view_preference', 'string', ['limit' => 20, 'default' => 'full'])
            ->addColumn('high_contrast',  'boolean', ['default' => false])
            ->addColumn('open_captions',  'boolean', ['default' => true])
            ->addColumn('subtitles',      'boolean', ['default' => true])
            ->addColumn('cinema_hoyts',   'boolean', ['default' => true])
            ->addColumn('cinema_village', 'boolean', ['default' => false])
            ->addColumn('cinema_palace',  'boolean', ['default' => false])
            ->addColumn('weekly_digest',  'boolean', ['default' => false])
            ->addColumn('new_releases',   'boolean', ['default' => false])
            ->addColumn('created',  'datetime', ['null' => true])
            ->addColumn('modified', 'datetime', ['null' => true])
            ->addIndex(['user_id'], ['unique' => true, 'name' => 'uniq_user'])
            ->create();
    }
}
