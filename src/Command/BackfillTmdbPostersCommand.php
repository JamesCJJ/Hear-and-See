<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\TmdbPosterService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\FactoryLocator;
use Throwable;

/**
 * Sweeps the movies table for rows whose poster_url is empty or not a real
 * URL and tries to fill them from TMDB. Safe to run repeatedly.
 *
 * Usage:
 *   bin/cake backfill_tmdb_posters
 *   bin/cake backfill_tmdb_posters --limit 50 --delay 1
 *   bin/cake backfill_tmdb_posters --refresh-all  (also retry rows with usable
 *                                                  URLs, useful after policy
 *                                                  changes)
 */
class BackfillTmdbPostersCommand extends Command
{
    public static function defaultName(): string
    {
        return 'backfill_tmdb_posters';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->addOption('limit', [
                'help' => 'Maximum number of movies to process. Default: no limit',
                'default' => null,
            ])
            ->addOption('delay', [
                'help' => 'Delay in seconds between TMDB requests. Default: 1',
                'default' => 1,
            ])
            ->addOption('refresh-all', [
                'help' => 'Also reprocess movies whose poster_url is already a real URL',
                'boolean' => true,
                'default' => false,
            ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $service = new TmdbPosterService();
        if (!$service->isConfigured()) {
            $io->error('Tmdb credentials not configured. Set Tmdb.bearerToken or Tmdb.apiKey in config/app_local.php.');
            return static::CODE_ERROR;
        }

        $limit = $args->getOption('limit');
        $limit = ($limit === null || $limit === '') ? null : (int)$limit;
        $delay = (int)$args->getOption('delay');
        $refreshAll = (bool)$args->getOption('refresh-all');

        $movies = FactoryLocator::get('Table')->get('Movies');

        $query = $movies->find()->orderByAsc('id');
        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        $candidates = $query->all()->toList();

        $processed = 0;
        $resolved = 0;
        $skipped = 0;
        $unmatched = 0;
        $errors = 0;

        foreach ($candidates as $movie) {
            $existing = (string)($movie->poster_url ?? '');
            $hasUsable = $service->posterLooksUsable($existing);
            if ($hasUsable && !$refreshAll) {
                $skipped++;
                continue;
            }

            $processed++;
            $io->out(sprintf(
                '[Movie %d] %s (%s)',
                (int)$movie->id,
                (string)$movie->title,
                $movie->release_year ?? '?'
            ));

            if ($delay > 0) {
                sleep($delay);
            }

            try {
                if ($refreshAll && $hasUsable) {
                    $movie->poster_url = '';
                }
                $url = $service->resolveAndPersist($movie);
            } catch (Throwable $e) {
                $errors++;
                $io->warning('  ' . $e->getMessage());
                continue;
            }

            if ($url === null) {
                $unmatched++;
                $io->out('  no TMDB match', 1);
            } else {
                $resolved++;
                $io->out('  -> ' . $url, 1);
            }
        }

        $io->success(sprintf(
            'Done. Processed: %d | Resolved: %d | Unmatched: %d | Skipped (already usable): %d | Errors: %d',
            $processed,
            $resolved,
            $unmatched,
            $skipped,
            $errors
        ));

        return static::CODE_SUCCESS;
    }
}
