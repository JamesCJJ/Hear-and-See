<?php
declare(strict_types=1);

namespace App\Command;

use App\Mailer\UserNotificationMailer;
use App\Service\EmailNotificationService;
use App\Service\UserPreferenceService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\FactoryLocator;
use Cake\I18n\FrozenTime;

class SendWeeklyDigestEmailsCommand extends Command
{
    public static function defaultName(): string
    {
        return 'send_weekly_digest_emails';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->addOption('days', [
                'help' => 'How many days ahead to include in the digest. Default: 7',
                'default' => 7,
            ])
            ->addOption('limit', [
                'help' => 'Maximum users to process. Default: all',
                'default' => null,
            ])
            ->addOption('dry-run', [
                'help' => 'Build the digest without sending emails.',
                'boolean' => true,
                'default' => false,
            ])
            ->addOption('force', [
                'help' => 'Send even if this week has already been logged for a user.',
                'boolean' => true,
                'default' => false,
            ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $days = max(1, (int)$args->getOption('days'));
        $limit = $args->getOption('limit');
        $limit = ($limit === null || $limit === '') ? null : max(1, (int)$limit);
        $dryRun = (bool)$args->getOption('dry-run');
        $force = (bool)$args->getOption('force');

        $usersTable = FactoryLocator::get('Table')->get('Users');
        $preferencesTable = FactoryLocator::get('Table')->get('UserPreferences');
        $service = new EmailNotificationService();

        $preferenceRows = $preferencesTable->find()
            ->where(['alert_weekly_digest' => 1])
            ->orderByAsc('user_id');

        if ($limit !== null) {
            $preferenceRows->limit($limit);
        }

        $processed = 0;
        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $fingerprint = $service->weeklyFingerprint();
        $weekLabel = FrozenTime::now()->format('j M Y');

        foreach ($preferenceRows->all() as $preferenceRow) {
            $processed++;
            $userId = (int)$preferenceRow->user_id;
            $user = $usersTable->find()->where(['id' => $userId])->first();

            if (!$user || empty($user->email)) {
                $skipped++;
                continue;
            }

            if (!$force && $service->hasEmailLog($userId, 'weekly_digest', $fingerprint)) {
                $io->out('Skipped user #' . $userId . ' — weekly digest already sent.');
                $skipped++;
                continue;
            }

            $preferences = UserPreferenceService::extractAlertPreferences(UserPreferenceService::read($userId));
            $items = $service->buildWeeklyDigestItems($userId, $preferences, $days, 12);
            $favouriteCinemas = $service->buildFavouriteCinemaSummary($userId);

            if ($items === [] && $favouriteCinemas === []) {
                $io->out('Skipped user #' . $userId . ' — no matching sessions or favourite cinemas.');
                $skipped++;
                continue;
            }

            $subject = 'Your Hear and See weekly captioned sessions digest';

            if ($dryRun) {
                $io->out('[dry-run] Would send weekly digest to ' . (string)$user->email . ' with ' . count($items) . ' sessions.');
                $sent++;
                continue;
            }

            try {
                (new UserNotificationMailer('default'))->send('weeklyDigest', [$user, $items, $favouriteCinemas, $preferences, $weekLabel]);
                $service->recordEmailLog($userId, 'weekly_digest', $fingerprint, (string)$user->email, $subject);
                $sent++;
                $io->success('Sent weekly digest to ' . (string)$user->email);
            } catch (\Throwable $e) {
                $failed++;
                $service->recordEmailLog($userId, 'weekly_digest', $fingerprint, (string)$user->email, $subject, 'failed', $e->getMessage());
                $io->err('Failed weekly digest for user #' . $userId . ': ' . $e->getMessage());
            }
        }

        $io->success(sprintf(
            'Done. Processed: %d | Sent: %d | Skipped: %d | Failed: %d',
            $processed,
            $sent,
            $skipped,
            $failed
        ));

        return $failed > 0 ? static::CODE_ERROR : static::CODE_SUCCESS;
    }
}
