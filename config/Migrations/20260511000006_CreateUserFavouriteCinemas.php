<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class CreateUserFavouriteCinemas extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('user_favourite_cinemas')) {
            return;
        }
        $this->table('user_favourite_cinemas', ['signed' => false])
            ->addColumn('user_id', 'integer', ['signed' => false])
            ->addColumn('cinema_source_id', 'integer', ['signed' => false])
            ->addColumn('created', 'datetime', ['null' => true])
            ->addColumn('modified', 'datetime', ['null' => true])
            ->addIndex(['user_id', 'cinema_source_id'], ['unique' => true, 'name' => 'uniq_user_cinema'])
            ->addIndex(['user_id'])
            ->create();
    }
}
