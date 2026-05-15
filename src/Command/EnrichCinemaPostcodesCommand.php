<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\FactoryLocator;

/**
 * Populate cinema_sources.postcode for rows that lack it.
 *
 *   bin/cake enrich_cinema_postcodes              # only fill missing rows
 *   bin/cake enrich_cinema_postcodes --refresh    # re-do every row
 *   bin/cake enrich_cinema_postcodes --limit 20
 *   bin/cake enrich_cinema_postcodes --delay 1.5
 *
 * Strategy per row:
 *   1. If address already contains a bare 4-digit token, take that as the
 *      postcode (zero-cost extraction).
 *   2. Otherwise, if the row has lat/lng (from geocode_cinemas), call
 *      Nominatim reverse-geocode. Same rate-limit etiquette: 1 req/sec
 *      stable User-Agent, no parallel.
 *
 * Idempotent. Designed to follow `bin/cake geocode_cinemas` so the
 * reverse step has lat/lng to work from.
 */
class EnrichCinemaPostcodesCommand extends Command
{
    public static function defaultName(): string
    {
        return 'enrich_cinema_postcodes';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->addOption('refresh', ['help' => 'Re-enrich every row, including those with a postcode already', 'boolean' => true])
            ->addOption('limit',   ['help' => 'Stop after N rows', 'short' => 'l'])
            ->addOption('delay',   ['help' => 'Seconds between Nominatim requests', 'default' => '1.1']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $tbl   = FactoryLocator::get('Table')->get('CinemaSources');
        $delay = (float)$args->getOption('delay');
        $limit = (int)$args->getOption('limit');
        $refresh = (bool)$args->getOption('refresh');

        $q = $tbl->find()->where(['is_active' => true])->orderAsc('id');
        if (!$refresh) {
            $q->where(['OR' => ['postcode IS' => null, 'postcode' => '']]);
        }
        if ($limit > 0) $q->limit($limit);

        $rows = $q->all();
        $io->out("Enriching postcode for {$rows->count()} cinema(s)...");

        $fromAddress = 0; $fromGeo = 0; $failed = 0;
        foreach ($rows as $r) {
            $postcode = null;

            // 1) Try regex extraction from address.
            if (!empty($r->address) && preg_match('/\b(\d{4})\b/', (string)$r->address, $m)) {
                $postcode = $m[1];
                $fromAddress++;
            } elseif (!empty($r->latitude) && !empty($r->longitude)) {
                // 2) Nominatim reverse-geocode.
                $postcode = $this->reverseGeocode(
                    (float)$r->latitude,
                    (float)$r->longitude,
                    $io
                );
                if ($postcode !== null) {
                    $fromGeo++;
                } else {
                    $failed++;
                }
                usleep((int)($delay * 1_000_000));
            } else {
                $io->warning("  #{$r->id} {$r->cinema_name} - no address postcode and no lat/lng, skipping");
                $failed++;
                continue;
            }

            if ($postcode !== null) {
                $r->postcode = $postcode;
                $tbl->saveOrFail($r);
                $io->out("  #{$r->id} {$r->cinema_name} -> {$postcode}");
            }
        }

        $io->success("Done. From address: {$fromAddress} | from geo: {$fromGeo} | failed: {$failed}");
        return $failed > 0 ? static::CODE_SUCCESS : static::CODE_SUCCESS;
    }

    private function reverseGeocode(float $lat, float $lng, ConsoleIo $io): ?string
    {
        $url = sprintf(
            'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=%s&lon=%s&zoom=18&addressdetails=1',
            urlencode((string)$lat),
            urlencode((string)$lng)
        );
        $ctx = stream_context_create([
            'http' => [
                'header'  => "User-Agent: HearAndSeeBot/1.0 (admin@hearandsee.com.au)\r\n",
                'timeout' => 10,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) return null;
        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['address']['postcode'])) return null;
        $pc = (string)$data['address']['postcode'];
        // Australian postcodes are 4 digits. Trim and validate.
        if (preg_match('/\d{4}/', $pc, $m)) return $m[0];
        return null;
    }
}
