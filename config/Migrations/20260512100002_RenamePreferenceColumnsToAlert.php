<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * The team's UserPreferenceService and Send*EmailsCommand code uses
 * `alert_*` column names but the migrations only wired up partial
 * versions. Rename the rest so the service reads + saves cleanly.
 */
class RenamePreferenceColumnsToAlert extends AbstractMigration
{
    public function change(): void
    {
        $renames = [
            'open_captions'   => 'alert_open_captions',
            'subtitles'       => 'alert_subtitles',
            'cinema_hoyts'    => 'alert_cinema_hoyts',
            'cinema_village'  => 'alert_cinema_village',
            'cinema_palace'   => 'alert_cinema_palace',
        ];

        foreach ($renames as $old => $new) {
            $t = $this->table('user_preferences');
            if ($t->hasColumn($old) && !$t->hasColumn($new)) {
                $t->renameColumn($old, $new)->update();
            }
        }
    }
}
