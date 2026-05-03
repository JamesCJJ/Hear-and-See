<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\TmdbPosterService;
use Cake\Datasource\FactoryLocator;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\FrozenTime;

class MoviesController extends AppController
{
    /**
     * Build a real movie detail record from database only.
     *
     * @return array<string, mixed>|null
     */
    private function getMovieFromDatabase(string $slug): ?array
    {
        try {
            $movies = FactoryLocator::get('Table')->get('Movies');
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');
        } catch (\Throwable) {
            return null;
        }

        try {
            $movie = $movies->find()
                ->where(['slug' => $slug])
                ->first();

            if (!$movie) {
                return null;
            }

            $sessions = $movieSessions->find()
                ->contain(['CinemaSources'])
                ->where([
                    'movie_id' => $movie->id,
                    'session_start >=' => date('Y-m-d H:i:s'),
                ])
                ->orderByAsc('session_start')
                ->all()
                ->toList();

            $captionTypes = [];
            $cinemas = [];

            foreach ($sessions as $session) {
                if (!empty($session->caption_type)) {
                    $captionTypes[] = (string)$session->caption_type;
                }

                if (!empty($session->cinema_source) && !empty($session->cinema_source->cinema_name)) {
                    $cinemas[] = (string)$session->cinema_source->cinema_name;
                }
            }

            $captionTypes = array_values(array_unique(array_filter($captionTypes)));
            $cinemas = array_values(array_unique(array_filter($cinemas)));

            $poster = trim((string)($movie->poster_url ?? ''));
            if ($poster === '') {
                $poster = 'posters/wicked.png';
            }

            $runtime = 'Unknown';
            $language = 'English';
            $synopsis = 'This movie is backed by live database session data.';
            $summary = 'Imported from the current cinema data source.';

            if (!empty($movie->raw_payload)) {
                $payload = json_decode((string)$movie->raw_payload, true);

                if (is_array($payload)) {
                    if (!empty($payload['RunningTime'])) {
                        $runtime = (string)$payload['RunningTime'] . ' minutes';
                    }

                    if (!empty($payload['Synopsis'])) {
                        $synopsis = (string)$payload['Synopsis'];
                    }

                    if (!empty($payload['ShortSynopsis'])) {
                        $summary = (string)$payload['ShortSynopsis'];
                    } elseif (!empty($payload['Synopsis'])) {
                        $summary = mb_strimwidth(strip_tags((string)$payload['Synopsis']), 0, 180, '...');
                    }
                }
            }

            if (preg_match('/\(([^)]+)\)$/', (string)$movie->title, $matches)) {
                $possibleLanguage = trim((string)$matches[1]);
                if ($possibleLanguage !== '' && !is_numeric($possibleLanguage)) {
                    $language = $possibleLanguage;
                }
            }

            $bookingUrl = 'https://www.eventcinemas.com.au/';
            if (!empty($sessions) && !empty($sessions[0]->booking_url)) {
                $bookingUrl = (string)$sessions[0]->booking_url;
            }

            return [
                'id' => (int)$movie->id,
                'slug' => (string)$movie->slug,
                'title' => (string)$movie->title,
                'poster' => $poster,
                'poster_alt' => 'Poster for ' . (string)$movie->title,
                'caption_types' => $captionTypes !== [] ? $captionTypes : ['Accessible Session'],
                'summary' => $summary,
                'synopsis' => $synopsis,
                'cinemas' => $cinemas,
                'language' => $language,
                'runtime' => $runtime,
                'booking_url' => $bookingUrl,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Get real upcoming sessions for one movie only.
     *
     * @return list<array<string, mixed>>
     */
    private function getUpcomingSessionsForMovie(int $movieId, int $limit = 12): array
    {
        try {
            $movieSessions = FactoryLocator::get('Table')->get('MovieSessions');

            $rows = $movieSessions->find()
                ->contain(['CinemaSources'])
                ->where([
                    'movie_id' => $movieId,
                    'session_start >=' => date('Y-m-d H:i:s'),
                ])
                ->orderByAsc('session_start')
                ->limit($limit)
                ->all()
                ->toList();

            $out = [];

            foreach ($rows as $row) {
                $sessionStart = $row->session_start instanceof FrozenTime
                    ? $row->session_start
                    : new FrozenTime((string)$row->session_start);

                $today = date('Y-m-d');
                $tomorrow = date('Y-m-d', strtotime('+1 day'));
                $sessionDay = $sessionStart->format('Y-m-d');

                if ($sessionDay === $today) {
                    $dateLabel = 'Today';
                } elseif ($sessionDay === $tomorrow) {
                    $dateLabel = 'Tomorrow';
                } else {
                    $dateLabel = $sessionStart->format('l');
                }

                $cinemaName = (string)($row->cinema_source->cinema_name ?? 'Unknown cinema');
                $suburbOrState = trim((string)($row->cinema_source->state_code ?? ''));
                if ($suburbOrState === '') {
                    $suburbOrState = 'Available location';
                }

                $out[] = [
                    'id' => (int)$row->id,
                    'date' => $dateLabel,
                    'time' => $sessionStart->format('g:i A'),
                    'caption' => (string)($row->caption_type ?? ''),
                    'cinema' => $cinemaName,
                    'suburb' => $suburbOrState,
                    'booking_url' => (string)($row->booking_url ?? ''),
                    'is_accessible' => !empty($row->is_accessible),
                    'session_date' => (string)($row->session_date ?? ''),
                    'session_time_display' => (string)($row->session_time_display ?? ''),
                ];
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public function view(string $slug): void
    {
        $movie = $this->getMovieFromDatabase($slug);

        if ($movie === null) {
            throw new NotFoundException('Movie not found.');
        }

        $upcomingSessions = $this->getUpcomingSessionsForMovie((int)$movie['id'], 12);

        $this->set(compact('movie', 'upcomingSessions'));
    }

    /**
     * Resolve a poster URL for a movie. Returns the existing poster_url if
     * it's already a usable http(s) URL; otherwise queries TMDB by title
     * + release year, persists the result, and returns it.
     *
     * Response shape:
     *   { "movie_id": 42, "title": "...", "poster_url": "https://...",
     *     "source": "stored" | "tmdb" | "none" }
     */
    public function poster(int $id): void
    {
        $this->request->allowMethod(['get']);

        $movies = FactoryLocator::get('Table')->get('Movies');
        $movie = $movies->find()->where(['id' => $id])->first();

        if ($movie === null) {
            throw new NotFoundException('Movie not found.');
        }

        $service = new TmdbPosterService();
        $existing = (string)($movie->poster_url ?? '');

        if ($service->posterLooksUsable($existing)) {
            $payload = [
                'movie_id' => (int)$movie->id,
                'title' => (string)$movie->title,
                'poster_url' => $existing,
                'source' => 'stored',
            ];
        } else {
            $resolved = null;
            if ($service->isConfigured()) {
                $resolved = $service->resolveAndPersist($movie);
            }

            $payload = [
                'movie_id' => (int)$movie->id,
                'title' => (string)$movie->title,
                'poster_url' => $resolved,
                'source' => $resolved === null ? 'none' : 'tmdb',
            ];
        }

        $this->viewBuilder()->setClassName('Json');
        $this->set('payload', $payload);
        $this->viewBuilder()->setOption('serialize', 'payload');
    }
}
