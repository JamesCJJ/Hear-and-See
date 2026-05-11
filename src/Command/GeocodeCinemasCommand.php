<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\FactoryLocator;

/**
 * Geocode every cinema_sources row that's missing lat/lng. Uses
 * Nominatim (OpenStreetMap, free, 1 req/sec rate-limit, no API key).
 *
 *   bin/cake geocode_cinemas              # process rows with no lat/lng yet
 *   bin/cake geocode_cinemas --refresh    # re-geocode every row
 *   bin/cake geocode_cinemas --limit 10   # stop after N rows (dry run friendly)
 *   bin/cake geocode_cinemas --delay 1.5  # seconds between requests (default 1.1)
 *
 * Nominatim policy: stable User-Agent + max 1 req/sec, no parallel.
 */
class GeocodeCinemasCommand extends Command
{
    public static function defaultName(): string
    {
        return 'geocode_cinemas';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->addOption('refresh', ['help' => 'Re-geocode rows that already have lat/lng', 'boolean' => true])
            ->addOption('limit',   ['help' => 'Stop after this many rows', 'short' => 'l'])
            ->addOption('delay',   ['help' => 'Seconds between Nominatim requests', 'default' => '1.1']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $tbl   = FactoryLocator::get('Table')->get('CinemaSources');
        $delay = (float)$args->getOption('delay');
        $limit = (int)$args->getOption('limit');

        $q = $tbl->find()
            ->where(['is_active' => true])
            ->orderAsc('id');
        if (!$args->getOption('refresh')) {
            $q->where(['OR' => ['latitude IS' => null, 'longitude IS' => null]]);
        }
        if ($limit > 0) {
            $q->limit($limit);
        }

        $rows = $q->all();
        $total = $rows->count();
        $io->out("Geocoding {$total} cinema(s)...");

        $done = 0; $failed = 0;
        foreach ($rows as $r) {
            // Build a sequence of progressively-broader queries. Try each
            // until one returns a hit. Lots of cinema addresses include
            // venue names ("Westfield Shopping Centre...") which trip
            // Nominatim, so we strip down to the last few comma-segments.
            $address = trim((string)$r->address);
            $state   = trim((string)$r->state_code);
            $name    = trim((string)$r->cinema_name);

            $variants = [];
            if ($address !== '') {
                $variants[] = $address;
                $parts = array_map('trim', explode(',', $address));
                // suburb + state + postcode (last 3 segments) — Nominatim's sweet spot
                if (count($parts) >= 3) {
                    $variants[] = implode(', ', array_slice($parts, -3));
                }
                if (count($parts) >= 2) {
                    $variants[] = implode(', ', array_slice($parts, -2));
                }
            }
            if ($name !== '' && $state !== '') {
                $variants[] = $name . ', ' . $state . ', Australia';
            }
            if ($name !== '') {
                $variants[] = $name . ', Australia';
            }

            $hit = null;
            foreach ($variants as $query) {
                if ($query === '') continue;
                $url = 'https://nominatim.openstreetmap.org/search?'
                     . http_build_query([
                         'q'              => $query,
                         'format'         => 'json',
                         'limit'          => 1,
                         'countrycodes'   => 'au',
                         'addressdetails' => 0,
                     ]);
                $ctx = stream_context_create(['http' => [
                    'method' => 'GET',
                    'header' => "User-Agent: hearandsee-cinema-geocoder/1.0 (admin@hearandsee.com.au)\r\n",
                    'timeout'=> 15,
                ]]);
                $resp = @file_get_contents($url, false, $ctx);
                if ($resp !== false) {
                    $data = json_decode($resp, true);
                    if (!empty($data[0]['lat']) && !empty($data[0]['lon'])) {
                        $hit = $data[0];
                        break;
                    }
                }
                // Respect Nominatim's 1 req/sec between variants too.
                usleep((int)($delay * 1_000_000));
            }

            $ctx = stream_context_create(['http' => [
                'method' => 'GET',
                'header' => "User-Agent: hearandsee-cinema-geocoder/1.0 (admin@hearandsee.com.au)\r\n",
                'timeout'=> 15,
            ]]);
            if ($hit === null) {
                $io->err("  [{$r->id}] {$r->cinema_name}: no match across " . count($variants) . " variant(s)");
                $failed++;
                usleep((int)($delay * 1_000_000));
                continue;
            }

            $r->latitude  = (float)$hit['lat'];
            $r->longitude = (float)$hit['lon'];
            $tbl->saveOrFail($r);
            $done++;
            $io->out("  [{$r->id}] {$r->cinema_name}: {$r->latitude}, {$r->longitude}");
            usleep((int)($delay * 1_000_000));
        }

        $io->success("Done. Geocoded: {$done} | Failed: {$failed}");
        return static::CODE_SUCCESS;
    }
}
