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
            $cinemaFilter = trim((string)$this->request->getQuery('cinema'));

            $sessionConditions = ['session_start >=' => date('Y-m-d H:i:s')];
            if ($caption === 'open-captions') {
                $sessionConditions['caption_type LIKE'] = '%Open Captions%';
            } elseif ($caption === 'subtitles') {
                $sessionConditions['caption_type LIKE'] = '%Subtitles%';
            }
            if ($dateFilter === 'today') {
                $sessionConditions['session_date'] = date('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
                $sessionConditions['session_date'] = $dateFilter;
                // If filtering by a specific date, we might want to include past sessions for that day
                if ($dateFilter === date('Y-m-d')) {
                    $sessionConditions['session_start >='] = date('Y-m-d H:i:s');
                } else {
                    unset($sessionConditions['session_start >=']);
                }
            }

            $cinemaConditions = [];
            if ($stateFilter) {
                $cinemaConditions['state_code'] = $stateFilter;
            }
            if ($cinemaFilter) {
                $cinemaConditions['id'] = $cinemaFilter;
            }

            if (!empty($cinemaConditions)) {
                $cinemaIds = $cinemaSourcesTable->find()
                    ->select(['id'])
                    ->where($cinemaConditions);
                $sessionConditions['cinema_source_id IN'] = $cinemaIds;
            }

            $movieConditions = [];
            if ($q !== '') {
                $movieConditions['title LIKE'] = '%' . $q . '%';
            }
            
            // Get all movies that have upcoming sessions matching the filters
            $movies = $moviesTable->find()
                ->where($movieConditions)
                ->where([
                    'id IN' => $movieSessionsTable->find()
                        ->select(['movie_id'])
                        ->where($sessionConditions)
                ])
                ->all()
                ->toList();
                
            $featuredMovies = [];
            foreach ($movies as $movie) {
                // Get sessions for this movie
                $sessions = $movieSessionsTable->find()
                    ->contain(['CinemaSources'])
                    ->where([
                        'movie_id' => $movie->id,
                    ] + $sessionConditions)
                    ->orderByAsc('session_start')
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
                
                $poster = (string)($movie->poster_url ?? '');
                if ($poster === '') {
                    $poster = 'posters/wicked.png';
                }
                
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
            
            // Get recent sessions
            $recentSessionsData = $movieSessionsTable->find()
                ->contain(['Movies', 'CinemaSources'])
                ->where(['session_start >=' => date('Y-m-d H:i:s')])
                ->orderByAsc('session_start')
                ->limit(6)
                ->all()
                ->toList();
                
            $recentSessions = [];
            foreach ($recentSessionsData as $session) {
                $date = new \DateTime($session->session_start->format('Y-m-d H:i:s'));
                $isToday = $date->format('Y-m-d') === date('Y-m-d');
                $isTomorrow = $date->format('Y-m-d') === date('Y-m-d', strtotime('+1 day'));
                
                if ($isToday) {
                    $dateStr = 'Today';
                } elseif ($isTomorrow) {
                    $dateStr = 'Tomorrow';
                } else {
                    $dateStr = $date->format('l');
                }
                
                $poster = (string)($session->movie->poster_url ?? '');
                if ($poster === '') {
                    $poster = 'posters/wicked.png';
                }
                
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
            
            // Calculate quick stats
            $sessionsThisWeek = $movieSessionsTable->find()
                ->where([
                    'session_start >=' => date('Y-m-d H:i:s'),
                    'session_start <=' => date('Y-m-d H:i:s', strtotime('+7 days'))
                ])
                ->count();
                
            $titlesNowShowing = $moviesTable->find()
                ->where([
                    'id IN' => $movieSessionsTable->find()
                        ->select(['movie_id'])
                        ->where(['session_start >=' => date('Y-m-d H:i:s')])
                ])
                ->count();
                
            $cinemasTracked = \Cake\Datasource\FactoryLocator::get('Table')->get('CinemaSources')->find()->count();
            
            $newSessionsToday = $movieSessionsTable->find()
                ->where([
                    'created >=' => date('Y-m-d 00:00:00', strtotime('-24 hours'))
                ])
                ->count();
                
            $quickStats = [
                ['value' => (string)$sessionsThisWeek, 'label' => 'sessions this week'],
                ['value' => (string)$titlesNowShowing, 'label' => 'titles now showing'],
                ['value' => (string)$cinemasTracked, 'label' => 'cinemas tracked'],
                ['value' => (string)$newSessionsToday, 'label' => 'new sessions today'],
            ];
            
            // Filter options for the form
            $statesQuery = $cinemaSourcesTable->find()
                ->select(['state_code'])
                ->where(['state_code IS NOT NULL', 'state_code !=' => ''])
                ->distinct(['state_code'])
                ->order(['state_code' => 'ASC'])
                ->all();
            $states = [];
            foreach ($statesQuery as $row) {
                $states[] = $row->state_code;
            }
                
            $cinemasList = $cinemaSourcesTable->find('list', [
                'keyField' => 'id',
                'valueField' => 'cinema_name'
            ])
            ->where(['is_active' => true])
            ->order(['cinema_name' => 'ASC'])
            ->toArray();
            
            $datesQuery = $movieSessionsTable->find()
                ->select(['session_date'])
                ->where(['session_date >=' => date('Y-m-d')])
                ->distinct(['session_date'])
                ->order(['session_date' => 'ASC'])
                ->all();
            $datesList = [];
            foreach ($datesQuery as $row) {
                $datesList[] = clone $row->session_date;
            }
                
            $dateOptions = [];
            foreach ($datesList as $d) {
                $dateObj = new \DateTime($d->format('Y-m-d'));
                if ($d->format('Y-m-d') === date('Y-m-d')) {
                    $dateOptions[$d->format('Y-m-d')] = 'Today (' . $dateObj->format('D, j M') . ')';
                } elseif ($d->format('Y-m-d') === date('Y-m-d', strtotime('+1 day'))) {
                    $dateOptions[$d->format('Y-m-d')] = 'Tomorrow (' . $dateObj->format('D, j M') . ')';
                } else {
                    $dateOptions[$d->format('Y-m-d')] = $dateObj->format('D, j M');
                }
            }
            
            $this->set(compact('featuredMovies', 'recentSessions', 'quickStats', 'states', 'cinemasList', 'dateOptions'));
        } catch (\Throwable $e) {
            \Cake\Log\Log::error($e->getMessage());
            // Fallback if database fails
            $this->set('featuredMovies', null);
            $this->set('recentSessions', null);
            $this->set('quickStats', null);
            $this->set('states', []);
            $this->set('cinemasList', []);
            $this->set('dateOptions', []);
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
