<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Datasource\FactoryLocator;
use Cake\I18n\FrozenTime;
use Cake\Routing\Router;

class EmailNotificationService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function buildWeeklyDigestItems(int $userId, array $preferences, int $days = 7, int $limit = 12): array
    {
        $now = FrozenTime::now();
        $end = $now->addDays(max(1, $days));

        try {
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $query = $movieSessionsTable->find()
                ->contain(['Movies', 'CinemaSources'])
                ->where([
                    'MovieSessions.session_start >=' => $now->format('Y-m-d H:i:s'),
                    'MovieSessions.session_start <=' => $end->format('Y-m-d H:i:s'),
                    'MovieSessions.is_accessible' => 1,
                ])
                ->orderByAsc('MovieSessions.session_start')
                ->limit($limit);

            $this->applyCaptionPreferenceFilter($query, $preferences);
            $this->applyCinemaNetworkFilter($query, $preferences);
            $this->applyPersonalisationFilter($query, $userId);

            return $this->normaliseSessionRows($query->all()->toList());
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildNewSessionAlertItems(int $userId, array $preferences, int $hours = 24, int $limit = 20): array
    {
        $now = FrozenTime::now();
        $cutoff = $now->subHours(max(1, $hours));

        try {
            $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
            $query = $movieSessionsTable->find()
                ->contain(['Movies', 'CinemaSources'])
                ->where([
                    'MovieSessions.session_start >=' => $now->format('Y-m-d H:i:s'),
                    'MovieSessions.is_accessible' => 1,
                ])
                ->where(function ($exp) use ($cutoff) {
                    return $exp->or([
                        'MovieSessions.created >=' => $cutoff->format('Y-m-d H:i:s'),
                        'MovieSessions.modified >=' => $cutoff->format('Y-m-d H:i:s'),
                    ]);
                })
                ->orderByAsc('MovieSessions.session_start')
                ->limit($limit * 2);

            $this->applyCaptionPreferenceFilter($query, $preferences);
            $this->applyCinemaNetworkFilter($query, $preferences);

            $items = $this->normaliseSessionRows($query->all()->toList());
            $out = [];

            foreach ($items as $item) {
                $sessionId = (int)($item['session_id'] ?? 0);
                if ($sessionId <= 0) {
                    continue;
                }

                if ($this->hasEmailLog($userId, 'new_session_alert', 'session:' . $sessionId)) {
                    continue;
                }

                $out[] = $item;
                if (count($out) >= $limit) {
                    break;
                }
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildFavouriteCinemaSummary(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $favouritesTable = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
            $rows = $favouritesTable->find()
                ->contain(['CinemaSources'])
                ->where(['UserFavouriteCinemas.user_id' => $userId])
                ->orderByAsc('CinemaSources.chain')
                ->orderByAsc('CinemaSources.cinema_name')
                ->all()
                ->toList();

            $out = [];
            foreach ($rows as $row) {
                if (empty($row->cinema_source)) {
                    continue;
                }

                $cinema = $row->cinema_source;
                $out[] = [
                    'name' => (string)($cinema->cinema_name ?? $cinema->cinema ?? 'Cinema'),
                    'chain' => (string)($cinema->chain ?? ''),
                    'location' => trim((string)($cinema->address ?? '')),
                    'url' => (string)($cinema->cinema_url ?? ''),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public function weeklyFingerprint(?FrozenTime $time = null): string
    {
        $time = $time ?? FrozenTime::now();

        return 'week:' . $time->format('o-W');
    }

    public function hasEmailLog(int $userId, string $emailType, string $fingerprint): bool
    {
        try {
            $logsTable = FactoryLocator::get('Table')->get('UserEmailLogs');

            return $logsTable->exists([
                'user_id' => $userId,
                'email_type' => $emailType,
                'fingerprint' => $fingerprint,
                'status' => 'sent',
            ]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function recordEmailLog(
        ?int $userId,
        string $emailType,
        string $fingerprint,
        string $recipientEmail,
        string $subject,
        string $status = 'sent',
        ?string $errorMessage = null
    ): void {
        try {
            $logsTable = FactoryLocator::get('Table')->get('UserEmailLogs');

            $row = null;
            if ($userId !== null) {
                $row = $logsTable->find()
                    ->where([
                        'user_id' => $userId,
                        'email_type' => $emailType,
                        'fingerprint' => $fingerprint,
                    ])
                    ->first();
            }

            if (!$row) {
                $row = $logsTable->newEmptyEntity();
                $row->user_id = $userId;
                $row->email_type = $emailType;
                $row->fingerprint = $fingerprint;
                $row->created = date('Y-m-d H:i:s');
            }

            $row->recipient_email = $recipientEmail;
            $row->subject = mb_substr($subject, 0, 255);
            $row->status = $status;
            $row->error_message = $errorMessage;
            $row->sent_at = date('Y-m-d H:i:s');
            $row->modified = date('Y-m-d H:i:s');
            $logsTable->save($row);
        } catch (\Throwable) {
        }
    }

    private function applyCaptionPreferenceFilter($query, array $preferences): void
    {
        $openCaptions = !empty($preferences['open_captions']);
        $subtitles = !empty($preferences['subtitles']);

        if (!$openCaptions && !$subtitles) {
            $query->where('1 = 0');
            return;
        }

        $or = [];
        if ($openCaptions) {
            $or[] = ['MovieSessions.caption_type LIKE' => '%Open%'];
            $or[] = ['MovieSessions.caption_type LIKE' => '%OC%'];
        }
        if ($subtitles) {
            $or[] = ['MovieSessions.caption_type LIKE' => '%Subtitle%'];
            $or[] = ['MovieSessions.caption_type LIKE' => '%Subtitles%'];
            $or[] = ['MovieSessions.caption_type LIKE' => '%ENG%'];
        }

        if ($or !== []) {
            $query->where(['OR' => $or]);
        }
    }

    private function applyCinemaNetworkFilter($query, array $preferences): void
    {
        $chains = [];
        if (!empty($preferences['cinema_hoyts'])) {
            $chains[] = 'HOYTS';
            $chains[] = 'Hoyts';
        }
        if (!empty($preferences['cinema_village'])) {
            $chains[] = 'Village';
        }
        if (!empty($preferences['cinema_palace'])) {
            $chains[] = 'Palace';
        }

        $chains = array_values(array_unique($chains));
        if ($chains === []) {
            $query->where('1 = 0');
            return;
        }

        $query->where(['CinemaSources.chain IN' => $chains]);
    }

    private function applyPersonalisationFilter($query, int $userId): void
    {
        $savedMovieIds = $this->savedMovieIds($userId);
        $favouriteCinemaIds = $this->favouriteCinemaIds($userId);

        $or = [];
        if ($savedMovieIds !== []) {
            $or[] = ['MovieSessions.movie_id IN' => $savedMovieIds];
        }
        if ($favouriteCinemaIds !== []) {
            $or[] = ['MovieSessions.cinema_source_id IN' => $favouriteCinemaIds];
        }

        if ($or !== []) {
            $query->where(['OR' => $or]);
        }
    }

    /**
     * @return list<int>
     */
    private function savedMovieIds(int $userId): array
    {
        try {
            $savedMoviesTable = FactoryLocator::get('Table')->get('UserSavedMovies');

            return array_map('intval', $savedMoviesTable->find()
                ->select(['movie_id'])
                ->where(['user_id' => $userId])
                ->all()
                ->extract('movie_id')
                ->toList());
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<int>
     */
    private function favouriteCinemaIds(int $userId): array
    {
        try {
            $favouritesTable = FactoryLocator::get('Table')->get('UserFavouriteCinemas');

            return array_map('intval', $favouritesTable->find()
                ->select(['cinema_source_id'])
                ->where(['user_id' => $userId])
                ->all()
                ->extract('cinema_source_id')
                ->toList());
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param list<mixed> $rows
     * @return list<array<string, mixed>>
     */
    private function normaliseSessionRows(array $rows): array
    {
        $items = [];

        foreach ($rows as $row) {
            if (empty($row->movie) || empty($row->cinema_source)) {
                continue;
            }

            $sessionStart = $row->session_start instanceof FrozenTime
                ? $row->session_start
                : new FrozenTime((string)$row->session_start);

            $movieSlug = (string)($row->movie->slug ?? '');
            $bookingUrl = trim((string)($row->booking_url ?? ''));

            $items[] = [
                'session_id' => (int)$row->id,
                'movie_id' => (int)($row->movie_id ?? 0),
                'movie_title' => (string)($row->movie->title ?? 'Untitled movie'),
                'movie_url' => $movieSlug !== '' ? Router::url('/movies/' . $movieSlug, true) : '',
                'cinema_name' => (string)($row->cinema_source->cinema_name ?? $row->cinema_source->cinema ?? 'Cinema'),
                'cinema_chain' => (string)($row->cinema_source->chain ?? ''),
                'cinema_location' => trim((string)($row->cinema_source->address ?? '')),
                'caption_type' => (string)($row->caption_type ?? 'Accessible session'),
                'session_date' => $sessionStart->format('D, j M Y'),
                'session_time' => $sessionStart->format('g:i A'),
                'booking_url' => $bookingUrl,
            ];
        }

        return $items;
    }
}
