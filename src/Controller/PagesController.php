<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */

namespace App\Controller;

use App\Service\TmdbPosterService;
use Cake\Core\Configure;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\View\Exception\MissingTemplateException;

/**
 * Static content controller
 *
 * This controller will render views from templates/Pages/
 *
 * @link https://book.cakephp.org/5/en/controllers/pages-controller.html
 */
class PagesController extends AppController
{
    public function home(): ?Response
    {
        try {
            $moviesTable = \Cake\Datasource\FactoryLocator::get('Table')->get('Movies');
            $movieSessionsTable = \Cake\Datasource\FactoryLocator::get('Table')->get('MovieSessions');
            $cinemaSourcesTable = \Cake\Datasource\FactoryLocator::get('Table')->get('CinemaSources');

            $q = trim((string)$this->request->getQuery('q'));
            $caption = trim((string)$this->request->getQuery('caption'));
            $dateFilter = trim((string)$this->request->getQuery('date'));
            $stateFilter = trim((string)$this->request->getQuery('state'));

            // chain + cinema accept legacy scalars AND #14 multi-select
            // arrays (?chain[]=Hoyts&chain[]=Event). Helper normalises
            // both into a clean list of non-empty strings.
            $multiQuery = function (string $name): array {
                $raw = $this->request->getQuery($name);
                if (is_array($raw)) {
                    return array_values(array_filter($raw, fn($v) => is_string($v) && trim($v) !== ''));
                }
                $scalar = trim((string)$raw);
                return $scalar === '' ? [] : [$scalar];
            };
            $cinemaFilter = $multiQuery('cinema');
            $chainFilter  = $multiQuery('chain');

            $now = date('Y-m-d H:i:s');
            $today = date('Y-m-d');

            $sessionConditions = ['session_start >=' => $now];

            if ($caption === 'open-captions') {
                $sessionConditions['caption_type LIKE'] = '%Open Captions%';
            } elseif ($caption === 'subtitles') {
                $sessionConditions['caption_type LIKE'] = '%Subtitles%';
            }

            if ($dateFilter === 'today') {
                $sessionConditions['session_date'] = $today;
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
                $sessionConditions['session_date'] = $dateFilter;

                if ($dateFilter === $today) {
                    $sessionConditions['session_start >='] = $now;
                } else {
                    unset($sessionConditions['session_start >=']);
                }
            }

            $cinemaConditions = [];
            if ($stateFilter !== '') {
                $cinemaConditions['state_code'] = $stateFilter;
            }
            if (!empty($cinemaFilter)) {
                $cinemaConditions['id IN'] = $cinemaFilter;
            }
            if (!empty($chainFilter)) {
                $cinemaConditions['chain IN'] = $chainFilter;
            }
            if (!empty($cinemaConditions)) {
                // Materialise the id list - Cake subqueries in IN clauses
                // make MySQL re-evaluate per outer row on this dataset.
                // 300× faster as an inline IN(...). Same trap as
                // SessionsController.
                $cinemaIds = $cinemaSourcesTable->find()
                    ->select(['id'])
                    ->where($cinemaConditions)
                    ->all()->extract('id')->toList();
                $sessionConditions['cinema_source_id IN'] = $cinemaIds;
            }

            $movieConditions = [];
            if ($q !== '') {
                $movieConditions['title LIKE'] = '%' . $q . '%';
            }

            $movies = $moviesTable->find()
                ->where($movieConditions)
                ->where([
                    'id IN' => $movieSessionsTable->find()
                        ->select(['movie_id'])
                        ->where($sessionConditions),
                ])
                ->orderByDesc('Movies.id')
                ->limit(12)
                ->all()
                ->toList();

            $featuredMovies = [];
            foreach ($movies as $movie) {
                $sessions = $movieSessionsTable->find()
                    ->contain(['CinemaSources' => ['strategy' => 'select']])
                    ->where([
                            'movie_id' => $movie->id,
                        ] + $sessionConditions)
                    ->orderByAsc('session_start')
                    ->limit(20)
                    ->all()
                    ->toList();

                $captionTypes = [];
                $cinemas = [];
                $nextSession = null;

                foreach ($sessions as $session) {
                    $captionTypes[] = (string)$session->caption_type;

                    if ($session->cinema_source) {
                        $cinemas[] = (string)$session->cinema_source->cinema_name;
                    }

                    if ($nextSession === null) {
                        $nextSession = $session;
                    }
                }

                $captionTypes = array_values(array_unique(array_filter($captionTypes)));
                $cinemas = array_values(array_unique(array_filter($cinemas)));

                $poster = (new TmdbPosterService())->posterUrlOrPlaceholder(
                    (string)($movie->title ?? ''),
                    (string)($movie->poster_url ?? '')
                );

                $nextSessionStr = 'TBA';
                if ($nextSession) {
                    $date = new \DateTime($nextSession->session_start->format('Y-m-d H:i:s'));
                    $nextSessionStr = $date->format('D · g:i A');
                }

                $featuredMovies[] = [
                    'slug' => (string)$movie->slug,
                    'title' => (string)$movie->title,
                    'poster' => $poster,
                    'poster_alt' => 'Poster for ' . (string)$movie->title,
                    'caption_types' => $captionTypes !== [] ? $captionTypes : ['Accessible Session'],
                    'summary' => 'Imported from the Event Cinema data source.',
                    'cinema' => $cinemas[0] ?? 'Various Cinemas',
                    'suburb' => 'Various Locations',
                    'next_session' => $nextSessionStr,
                    'status' => 'Now Showing',
                ];
            }

            $recentSessionsData = $movieSessionsTable->find()
                ->contain(['Movies' => ['strategy' => 'select'], 'CinemaSources' => ['strategy' => 'select']])
                ->where(['session_start >=' => $now])
                ->orderByAsc('session_start')
                ->limit(6)
                ->all()
                ->toList();

            $recentSessionsMode = 'upcoming';

            if ($recentSessionsData === []) {
                $recentSessionsData = $movieSessionsTable->find()
                    ->contain(['Movies' => ['strategy' => 'select'], 'CinemaSources' => ['strategy' => 'select']])
                    ->orderByDesc('MovieSessions.created')
                    ->orderByDesc('MovieSessions.session_start')
                    ->limit(6)
                    ->all()
                    ->toList();

                $recentSessionsMode = 'latest_imported';
            }

            $recentSessions = [];
            foreach ($recentSessionsData as $session) {
                $date = new \DateTime($session->session_start->format('Y-m-d H:i:s'));
                $isToday = $date->format('Y-m-d') === $today;
                $isTomorrow = $date->format('Y-m-d') === date('Y-m-d', strtotime('+1 day'));
                $isPast = $date->format('Y-m-d H:i:s') < $now;

                if ($recentSessionsMode === 'latest_imported' && $isPast) {
                    $dateStr = 'Past session';
                } elseif ($isToday) {
                    $dateStr = 'Today';
                } elseif ($isTomorrow) {
                    $dateStr = 'Tomorrow';
                } else {
                    $dateStr = $date->format('l');
                }

                $poster = (new TmdbPosterService())->posterUrlOrPlaceholder(
                    (string)($session->movie->title ?? ''),
                    (string)($session->movie->poster_url ?? '')
                );

                $recentSessions[] = [
                    'movie' => (string)$session->movie->title,
                    'slug' => (string)$session->movie->slug,
                    'poster' => $poster,
                    'poster_alt' => 'Poster for ' . (string)$session->movie->title,
                    'date' => $dateStr,
                    'time' => $date->format('g:i A'),
                    'cinema' => $session->cinema_source ? (string)$session->cinema_source->cinema_name : 'Unknown Cinema',
                    'suburb' => 'Various Locations',
                    'caption' => (string)$session->caption_type,
                ];
            }

            $sessionsThisWeek = $movieSessionsTable->find()
                ->where([
                    'session_start >=' => $now,
                    'session_start <=' => date('Y-m-d H:i:s', strtotime('+7 days')),
                ])
                ->count();

            $titlesNowShowing = $moviesTable->find()
                ->where([
                    'id IN' => $movieSessionsTable->find()
                        ->select(['movie_id'])
                        ->where(['session_start >=' => $now]),
                ])
                ->count();

            $cinemasTracked = $cinemaSourcesTable->find()->count();

            $newSessionsToday = $movieSessionsTable->find()
                ->where([
                    'created >=' => date('Y-m-d 00:00:00', strtotime('-24 hours')),
                ])
                ->count();

            $lastImportedSessionEntity = $movieSessionsTable->find()
                ->select(['created'])
                ->where(['created IS NOT' => null])
                ->orderByDesc('created')
                ->first();

            $lastImportedAt = null;
            if ($lastImportedSessionEntity && $lastImportedSessionEntity->created) {
                $lastImportedAt = $lastImportedSessionEntity->created->format('j M Y, g:i A');
            }

            $quickStats = [
                ['value' => (string)$sessionsThisWeek, 'label' => 'sessions this week'],
                ['value' => (string)$titlesNowShowing, 'label' => 'titles now showing'],
                ['value' => (string)$cinemasTracked, 'label' => 'cinemas tracked'],
                ['value' => (string)$newSessionsToday, 'label' => 'new sessions today'],
            ];

            $cmsBlocks = [];
            try {
                $contentBlocksTable = \Cake\Datasource\FactoryLocator::get('Table')->get('ContentBlocks');
                $rows = $contentBlocksTable->find()->where(['is_active' => true])->all();
                foreach ($rows as $row) {
                    $cmsBlocks[(string)$row->block_key] = (string)($row->content ?? '');
                }
            } catch (\Throwable) {
                $cmsBlocks = [];
            }

            $statesQuery = $cinemaSourcesTable->find()
                ->select(['state_code'])
                ->where([
                    'state_code IS NOT NULL',
                    'state_code !=' => '',
                ])
                ->distinct(['state_code'])
                ->orderBy(['state_code' => 'ASC'])
                ->all();

            $states = [];
            foreach ($statesQuery as $row) {
                $states[] = $row->state_code;
            }

            $cinemasList = $cinemaSourcesTable->find(
                'list',
                keyField: 'id',
                valueField: 'cinema_name'
            )
                ->where(['is_active' => true])
                ->orderBy(['cinema_name' => 'ASC'])
                ->toArray();

            $datesQuery = $movieSessionsTable->find()
                ->select(['session_date'])
                ->where(['session_date >=' => $today])
                ->distinct(['session_date'])
                ->orderBy(['session_date' => 'ASC'])
                ->all();

            $datesList = [];
            foreach ($datesQuery as $row) {
                $datesList[] = clone $row->session_date;
            }

            $dateOptions = [];
            foreach ($datesList as $d) {
                $dateObj = new \DateTime($d->format('Y-m-d'));

                if ($d->format('Y-m-d') === $today) {
                    $dateOptions[$d->format('Y-m-d')] = 'Today (' . $dateObj->format('D, j M') . ')';
                } elseif ($d->format('Y-m-d') === date('Y-m-d', strtotime('+1 day'))) {
                    $dateOptions[$d->format('Y-m-d')] = 'Tomorrow (' . $dateObj->format('D, j M') . ')';
                } else {
                    $dateOptions[$d->format('Y-m-d')] = $dateObj->format('D, j M');
                }
            }

            $hasFeaturedMovies = $featuredMovies !== [];
            $hasRecentSessions = $recentSessions !== [];
            $hasUpcomingSessions = $sessionsThisWeek > 0;

            $emptyStateMessage = null;
            if (!$hasUpcomingSessions) {
                $emptyStateMessage = 'There are currently no future captioned sessions in the database. Please run the scraper again to refresh the next 14 days of listings.';
            }

            $this->set(compact(
                'featuredMovies',
                'recentSessions',
                'quickStats',
                'states',
                'cinemasList',
                'dateOptions',
                'hasFeaturedMovies',
                'hasRecentSessions',
                'hasUpcomingSessions',
                'recentSessionsMode',
                'lastImportedAt',
                'emptyStateMessage',
                'cmsBlocks'
            ));
        } catch (\Throwable $e) {
            \Cake\Log\Log::error($e->getMessage());

            $this->set('featuredMovies', null);
            $this->set('recentSessions', null);
            $this->set('quickStats', [
                ['value' => '0', 'label' => 'sessions this week'],
                ['value' => '0', 'label' => 'titles now showing'],
                ['value' => '0', 'label' => 'cinemas tracked'],
                ['value' => '0', 'label' => 'new sessions today'],
            ]);
            $this->set('states', []);
            $this->set('cinemasList', []);
            $this->set('dateOptions', []);
            $this->set('hasFeaturedMovies', false);
            $this->set('hasRecentSessions', false);
            $this->set('hasUpcomingSessions', false);
            $this->set('recentSessionsMode', 'upcoming');
            $this->set('lastImportedAt', null);
            $this->set('emptyStateMessage', 'The homepage could not load live session data right now. Please check the database connection and try again.');
            $this->set('cmsBlocks', []);
        }

        return $this->render('home');
    }

    /**
     * Displays a view
     *
     * @param string ...$path Path segments.
     * @return \Cake\Http\Response|null
     * @throws \Cake\Http\Exception\ForbiddenException When a directory traversal attempt.
     * @throws \Cake\View\Exception\MissingTemplateException When the view file could not
     *   be found and in debug mode.
     * @throws \Cake\Http\Exception\NotFoundException When the view file could not
     *   be found and not in debug mode.
     * @throws \Cake\View\Exception\MissingTemplateException In debug mode.
     */
    public function display(string ...$path): ?Response
    {
        if (!$path || $path[0] === 'home') {
            return $this->redirect(['controller' => 'Pages', 'action' => 'home']);
        }

        if (in_array('..', $path, true) || in_array('.', $path, true)) {
            throw new ForbiddenException();
        }

        $page = $subpage = null;

        if (!empty($path[0])) {
            $page = $path[0];
        }

        if (!empty($path[1])) {
            $subpage = $path[1];
        }

        $this->set(compact('page', 'subpage'));

        try {
            return $this->render(implode('/', $path));
        } catch (MissingTemplateException $exception) {
            if (Configure::read('debug')) {
                throw $exception;
            }

            throw new NotFoundException();
        }
    }
}
