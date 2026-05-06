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

class SendNewSessionAlertEmailsCommand extends Command
{
    public static function defaultName(): string
    {
        return 'send_new_session_alert_emails';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->addOption('hours', [
                'help' => 'How far back to look for newly created/modified accessible sessions. Default: 24',
                'default' => 24,
            ])
            ->addOption('limit', [
                'help' => 'Maximum users to process. Default: all',
                'default' => null,
            ])
            ->addOption('per-user-limit', [
                'help' => 'Maximum new sessions per user email. Default: 20',
                'default' => 20,
            ])
            ->addOption('dry-run', [
                'help' => 'Build alerts without sending emails.',
                'boolean' => true,
                'default' => false,
            ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $hours = max(1, (int)$args->getOption('hours'));
        $limit = $args->getOption('limit');
        $limit = ($limit === null || $limit === '') ? null : max(1, (int)$limit);
        $perUserLimit = max(1, (int)$args->getOption('per-user-limit'));
        $dryRun = (bool)$args->getOption('dry-run');

        $usersTable = FactoryLocator::get('Table')->get('Users');
        $preferencesTable = FactoryLocator::get('Table')->get('UserPreferences');
        $service = new EmailNotificationService();

        $preferenceRows = $preferencesTable->find()
            ->where(['alert_new_releases' => 1])
            ->orderByAsc('user_id');

        if ($limit !== null) {
            $preferenceRows->limit($limit);
        }

        $processed = 0;
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($preferenceRows->all() as $preferenceRow) {
            $processed++;
            $userId = (int)$preferenceRow->user_id;
            $user = $usersTable->find()->where(['id' => $userId])->first();

            if (!$user || empty($user->email)) {
                $skipped++;
                continue;
            }

            $preferences = UserPreferenceService::extractAlertPreferences(UserPreferenceService::read($userId));
            $items = $service->buildNewSessionAlertItems($userId, $preferences, $hours, $perUserLimit);

            if ($items === []) {
                $io->out('Skipped user #' . $userId . ' — no new matching sessions.');
                $skipped++;
                continue;
            }

            $subject = count($items) . ' new Hear and See captioned ' . (count($items) === 1 ? 'session' : 'sessions');

            if ($dryRun) {
                $io->out('[dry-run] Would send new-session alert to ' . (string)$user->email . ' with ' . count($items) . ' sessions.');
                $sent++;
                continue;
            }

            try {
                (new UserNotificationMailer('default'))->send('newSessionAlerts', [$user, $items, $preferences]);

                foreach ($items as $item) {
                    $sessionId = (int)($item['session_id'] ?? 0);
                    if ($sessionId > 0) {
                        $service->recordEmailLog($userId, 'new_session_alert', 'session:' . $sessionId, (string)$user->email, $subject);
                    }
                }

                $sent++;
                $io->success('Sent new-session alert to ' . (string)$user->email);
            } catch (\Throwable $e) {
                $failed++;
                $service->recordEmailLog($userId, 'new_session_alert', 'batch:' . date('YmdHis'), (string)$user->email, $subject, 'failed', $e->getMessage());
                $io->err('Failed new-session alert for user #' . $userId . ': ' . $e->getMessage());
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
