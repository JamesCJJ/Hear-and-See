<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Datasource\FactoryLocator;

class SeedMovingStoryCinemasCommand extends Command
{
    public static function defaultName(): string
    {
        return 'seed_movingstory_cinemas';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = require CONFIG . 'movingstory_cinema_starter.php';

        $table = FactoryLocator::get('Table')->get('CinemaSources');

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $existing = $table->find()
                ->where([
                    'chain' => (string)($row['chain'] ?? ''),
                    'cinema_name' => (string)($row['cinema_name'] ?? ''),
                ])
                ->first();

            if ($existing) {
                $entity = $table->patchEntity($existing, $row);
                $table->saveOrFail($entity);
                $updated++;
                continue;
            }

            $entity = $table->newEntity($row);
            $table->saveOrFail($entity);
            $created++;
        }

        $io->success(sprintf(
            'Seeded MovingStory starter cinemas. Created: %d, Updated: %d',
            $created,
            $updated
        ));

        return static::CODE_SUCCESS;
    }
}
