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
 * Backfill missing genres / rating / director / synopsis / runtime on
 * movies using TMDB. Fill-on-blank only - we never overwrite a scraper-
 * supplied value, so re-running on a refreshed catalogue is safe.
 *
 * Writes the enriched fields back into movies.raw_payload under the same
 * keys MoviesController already reads (Rating, MovieGenres, Director,
 * MainCast, Synopsis, RunningTime). poster_url goes to the dedicated
 * column when blank.
 *
 * Usage:
 *   bin/cake enrich_movies_metadata
 *   bin/cake enrich_movies_metadata --limit 25 --dry-run
 *   bin/cake enrich_movies_metadata --refresh-all  (overwrite even fields
 *                                                   the scraper had -
 *                                                   useful after a rating
 *                                                   normalisation tweak)
 *   bin/cake enrich_movies_metadata --slug some-movie  (single movie)
 */
class EnrichMoviesMetadataCommand extends Command
{
    public static function defaultName(): string
    {
        return 'enrich_movies_metadata';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->addOption('limit', [
                'help'    => 'Cap the number of movies to process. Default: no cap.',
                'default' => null,
            ])
            ->addOption('delay', [
                'help'    => 'Seconds to sleep between TMDB requests (rate-limit cushion).',
                'default' => '0',
            ])
            ->addOption('refresh-all', [
                'help'    => 'Overwrite existing scraper-supplied fields too, not just blanks.',
                'boolean' => true,
                'default' => false,
            ])
            ->addOption('dry-run', [
                'help'    => 'Look up TMDB and report what would change; do not save.',
                'boolean' => true,
                'default' => false,
            ])
            ->addOption('slug', [
                'help'    => 'Run on a single movie by slug. Useful for testing.',
                'default' => null,
            ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $service = new TmdbPosterService();
        if (!$service->isConfigured()) {
            $io->error('TMDB credentials not configured. Set Tmdb.bearerToken in config/app_local.php.');
            return static::CODE_ERROR;
        }

        $limit      = $args->getOption('limit');
        $delay      = (float)$args->getOption('delay');
        $refreshAll = (bool)$args->getOption('refresh-all');
        $dryRun     = (bool)$args->getOption('dry-run');
        $slug       = trim((string)$args->getOption('slug'));

        $moviesTable = FactoryLocator::get('Table')->get('Movies');
        $query = $moviesTable->find();
        if ($slug !== '') {
            $query->where(['slug' => $slug]);
        }
        if ($limit !== null && (int)$limit > 0) {
            $query->limit((int)$limit);
        }

        $stats = [
            'processed'      => 0,
            'matched'        => 0,
            'no_match'       => 0,
            'updated'        => 0,
            'fields_written' => 0,
            'skipped_full'   => 0,
            'errors'         => 0,
        ];

        foreach ($query->all() as $movie) {
            $stats['processed']++;
            $title = (string)($movie->title ?? '');
            $year  = !empty($movie->release_year) ? (int)$movie->release_year : null;

            $rawPayload = is_string($movie->raw_payload ?? null)
                ? (string)$movie->raw_payload
                : '';
            $payload = $rawPayload !== '' ? (json_decode($rawPayload, true) ?: []) : [];
            if (!is_array($payload)) { $payload = []; }

            // What's already present? When --refresh-all isn't set, we
            // leave any non-empty field alone.
            $hasRating   = $this->extantRating($payload) !== '';
            $hasGenres   = $this->extantGenres($payload) !== [];
            $hasDirector = !empty($payload['Director']);
            $hasCast     = !empty($payload['MainCast']);
            $hasSynopsis = !empty($payload['Synopsis']) || !empty($payload['summary']);
            $hasRuntime  = !empty($payload['RunningTime']) || !empty($payload['duration']);
            $hasPoster   = $service->posterLooksUsable((string)($movie->poster_url ?? ''));

            if (!$refreshAll
                && $hasRating && $hasGenres && $hasDirector && $hasCast
                && $hasSynopsis && $hasRuntime && $hasPoster) {
                $stats['skipped_full']++;
                continue;
            }

            try {
                $meta = $service->findMetadata($title, $year);
            } catch (Throwable $e) {
                $io->warning("  [#{$movie->id}] {$title}: error fetching TMDB - {$e->getMessage()}");
                $stats['errors']++;
                continue;
            }
            if ($meta === null) {
                $stats['no_match']++;
                $io->verbose("  [#{$movie->id}] {$title}: no TMDB match");
                if ($delay > 0) usleep((int)($delay * 1_000_000));
                continue;
            }
            $stats['matched']++;

            $changes = $this->mergeMetadata($payload, $meta, $movie, $refreshAll, $service);
            if ($changes === []) {
                $io->verbose("  [#{$movie->id}] {$title}: nothing to fill");
                if ($delay > 0) usleep((int)($delay * 1_000_000));
                continue;
            }

            $io->out(sprintf(
                '  [#%d] %s → +%s',
                (int)$movie->id,
                $title,
                implode(', ', $changes)
            ));
            $stats['fields_written'] += count($changes);

            if (!$dryRun) {
                try {
                    $movie->raw_payload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $movie->setDirty('raw_payload', true);
                    if (in_array('poster_url', $changes, true)) {
                        $movie->setDirty('poster_url', true);
                    }
                    $moviesTable->saveOrFail($movie);
                    $stats['updated']++;
                } catch (Throwable $e) {
                    $io->error("  [#{$movie->id}] save failed: {$e->getMessage()}");
                    $stats['errors']++;
                }
            }

            if ($delay > 0) usleep((int)($delay * 1_000_000));
        }

        $io->hr();
        $io->out('Done. Stats:');
        foreach ($stats as $k => $v) {
            $io->out(sprintf('  %-15s %d', $k, $v));
        }
        if ($dryRun) {
            $io->info('Dry run - nothing was written. Drop --dry-run to apply.');
        }
        return static::CODE_SUCCESS;
    }

    /** Whatever rating string the existing payload exposes, or ''. */
    private function extantRating(array $payload): string
    {
        foreach (['Rating', 'RatingCode', 'classification', 'Classification'] as $k) {
            if (!empty($payload[$k]) && is_string($payload[$k])) {
                return $payload[$k];
            }
        }
        if (!empty($payload['rating']) && is_array($payload['rating']) && !empty($payload['rating']['id'])) {
            return (string)$payload['rating']['id'];
        }
        return '';
    }

    /** Genre array the existing payload exposes (collapsed from any of the shapes). */
    private function extantGenres(array $payload): array
    {
        if (!empty($payload['MovieGenres']) && is_array($payload['MovieGenres'])) {
            return array_filter(array_column($payload['MovieGenres'], 'Name'));
        }
        if (!empty($payload['Genres']) && is_array($payload['Genres'])) {
            return array_map(fn($g) => is_array($g) ? ($g['Name'] ?? '') : (string)$g, $payload['Genres']);
        }
        if (!empty($payload['genres']) && is_array($payload['genres'])) {
            return array_filter(array_map('strval', $payload['genres']));
        }
        return [];
    }

    /**
     * Merge TMDB metadata into the payload (and entity poster_url) using
     * the keys MoviesController reads. Returns the list of field names
     * actually written so the caller can report and only flag dirty.
     */
    private function mergeMetadata(
        array &$payload,
        array $meta,
        object $movie,
        bool $refreshAll,
        TmdbPosterService $service
    ): array {
        $changes = [];

        // Rating - normalised AU set.
        if ($meta['rating'] !== '' && ($refreshAll || $this->extantRating($payload) === '')) {
            $payload['Rating'] = $meta['rating'];
            $changes[] = 'rating';
        }
        // Genres - write the rich shape MoviesController prefers.
        if (!empty($meta['genres']) && ($refreshAll || $this->extantGenres($payload) === [])) {
            $payload['MovieGenres'] = array_map(fn($g) => ['Name' => $g], $meta['genres']);
            $changes[] = 'genres';
        }
        // Director.
        if ($meta['director'] !== '' && ($refreshAll || empty($payload['Director']))) {
            $payload['Director'] = $meta['director'];
            $changes[] = 'director';
        }
        // Cast.
        if ($meta['cast'] !== '' && ($refreshAll || empty($payload['MainCast']))) {
            $payload['MainCast'] = $meta['cast'];
            $changes[] = 'cast';
        }
        // Synopsis - fill the long form; the controller derives summary
        // from it automatically.
        if ($meta['overview'] !== '' && ($refreshAll || (empty($payload['Synopsis']) && empty($payload['summary'])))) {
            $payload['Synopsis'] = $meta['overview'];
            $changes[] = 'synopsis';
        }
        // Runtime - store as a number; controller appends " min".
        if ($meta['runtime'] !== null && ($refreshAll || (empty($payload['RunningTime']) && empty($payload['duration'])))) {
            $payload['RunningTime'] = $meta['runtime'];
            $changes[] = 'runtime';
        }
        // Poster URL goes to the dedicated column, not raw_payload.
        if ($meta['poster_url'] !== null
            && ($refreshAll || !$service->posterLooksUsable((string)($movie->poster_url ?? '')))
        ) {
            $movie->poster_url = $meta['poster_url'];
            $changes[] = 'poster_url';
        }

        // Track that this row was enriched, with a timestamp + tmdb id -
        // makes the next dry-run report-only easier to read.
        if ($changes !== []) {
            $payload['_tmdb_enriched_at'] = gmdate('c');
            $payload['_tmdb_id']          = $meta['tmdb_id'];
        }

        return $changes;
    }
}
