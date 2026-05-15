<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Adds an explicit postcode column to cinema_sources. We already store
 * lat/lng (see AddGeoToCinemaSources). Storing the postcode separately
 * lets the public cinema search match exact 4-digit queries like "3000"
 * without depending on the address string containing the postcode (the
 * Hoyts addresses notably don't).
 *
 * Populated by `bin/cake enrich_cinema_postcodes` (one-off + idempotent),
 * which first tries a regex pull from the existing address string and
 * falls back to Nominatim reverse-geocoding via the stored lat/lng.
 */
class AddPostcodeToCinemaSources extends AbstractMigration
{
    public function change(): void
    {
        $t = $this->table('cinema_sources');
        if (!$t->hasColumn('postcode')) {
            $t->addColumn('postcode', 'string', [
                'limit' => 4, 'null' => true, 'default' => null, 'after' => 'state_code',
            ]);
            $t->addIndex(['postcode'], ['name' => 'idx_cs_postcode']);
            $t->update();
        }
    }
}
