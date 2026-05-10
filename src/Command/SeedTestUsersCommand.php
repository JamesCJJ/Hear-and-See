<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Datasource\FactoryLocator;

/**
 * Idempotent seeder for the three demo accounts (one per role).
 * UsersTable::beforeSave hashes the password on save, so we pass plaintext here.
 */
class SeedTestUsersCommand extends Command
{
    public static function defaultName(): string
    {
        return 'seed_test_users';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $users = [
            ['email' => 'trash@oogabooga.cloud',     'name' => 'Demo Customer', 'role' => 'user'],
            ['email' => 'gibberish@oogabooga.cloud', 'name' => 'Demo Cinema',   'role' => 'cinema'],
            ['email' => 'important@oogabooga.cloud', 'name' => 'Demo Admin',   'role' => 'admin'],
        ];

        $password = "demo1234!";
        $table = FactoryLocator::get('Table')->get('Users');

        $created = 0;
        $updated = 0;

        foreach ($users as $row) {
            $existing = $table->find()->where(['email' => $row['email']])->first();
            $row["password"] = $password;

            if ($existing) {
                $entity = $table->patchEntity($existing, $row);
                $entity->set('role', $row['role'], ['guard' => false]);
                $table->saveOrFail($entity);
                $updated++;
                continue;
            }

            $entity = $table->newEntity($row);
            $entity->set('role', $row['role'], ['guard' => false]);
            $table->saveOrFail($entity);
            $created++;
        }

        $io->success(sprintf(
            'Demo accounts ready. Created: %d | Updated: %d | Password: %s',
            $created,
            $updated,
            $password
        ));

        return static::CODE_SUCCESS;
    }
}
