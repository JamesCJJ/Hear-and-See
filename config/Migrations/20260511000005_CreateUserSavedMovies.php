<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class CreateUserSavedMovies extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('user_saved_movies')) {
            return;
        }
        $this->table('user_saved_movies', ['signed' => false])
            ->addColumn('user_id', 'integer', ['signed' => false])
            ->addColumn('movie_id', 'integer', ['signed' => false])
            ->addColumn('created', 'datetime', ['null' => true])
            ->addColumn('modified', 'datetime', ['null' => true])
            ->addIndex(['user_id', 'movie_id'], ['unique' => true, 'name' => 'uniq_user_movie'])
            ->addIndex(['user_id'])
            ->create();
    }
}
