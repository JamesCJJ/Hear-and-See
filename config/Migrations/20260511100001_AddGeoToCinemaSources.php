<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * Adds latitude + longitude columns to cinema_sources so the
 * Near-me button on /cinemas can rank by distance.
 */
class AddGeoToCinemaSources extends AbstractMigration
{
    public function change(): void
    {
        $t = $this->table('cinema_sources');
        if (!$t->hasColumn('latitude')) {
            $t->addColumn('latitude', 'decimal', [
                'precision' => 10, 'scale' => 7, 'null' => true, 'after' => 'state_code',
            ]);
        }
        if (!$t->hasColumn('longitude')) {
            $t->addColumn('longitude', 'decimal', [
                'precision' => 10, 'scale' => 7, 'null' => true, 'after' => 'latitude',
            ]);
        }
        $t->update();
    }
}
