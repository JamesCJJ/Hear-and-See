<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\MovingStoryCinemaScraperService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

class ScrapeMovingStorySessionsCommand extends Command
{
    public static function defaultName(): string
    {
        return 'scrape_movingstory_sessions';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->addOption('days', [
                'help' => 'How many days forward to keep. Default: 14',
                'default' => 14,
            ])
            ->addOption('delay', [
                'help' => 'Delay in seconds between requests. Default: 1',
                'default' => 1,
            ])
            ->addOption('row-limit', [
                'help' => 'Development row limit. Example: 5 or 10. Default: no limit',
                'default' => null,
            ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $days = (int)$args->getOption('days');
        $delay = (int)$args->getOption('delay');
        $rowLimit = $args->getOption('row-limit');

        $rowLimit = ($rowLimit === null || $rowLimit === '')
            ? null
            : (int)$rowLimit;

        $service = new MovingStoryCinemaScraperService();

        $result = $service->scrape(
            days: $days,
            delaySeconds: $delay,
            rowLimit: $rowLimit,
            io: $io
        );

        $io->success(sprintf(
            'Done. Sources processed: %d | Requests attempted: %d | Movies upserted: %d | Sessions saved: %d | Skipped duplicates: %d | Errors: %d',
            $result['sources_processed'],
            $result['requests_attempted'],
            $result['movies_upserted'],
            $result['sessions_saved'],
            $result['sessions_skipped'],
            $result['errors']
        ));

        return static::CODE_SUCCESS;
    }
}
