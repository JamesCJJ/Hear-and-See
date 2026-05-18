<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\FactoryLocator;

class CinemasController extends AppController
{
    public function index(): void
    {
        try {
            $cinemaSourcesTable = FactoryLocator::get('Table')->get('CinemaSources');

            $q = trim((string)$this->request->getQuery('q'));
            $stateFilter = trim((string)$this->request->getQuery('state'));
            $chainFilter = trim((string)$this->request->getQuery('chain'));
            // Near me, sort by Haversine distance when valid lat+lng present.
            $userLat = (string)$this->request->getQuery('lat');
            $userLng = (string)$this->request->getQuery('lng');
            $hasUserGeo = is_numeric($userLat) && is_numeric($userLng);

            $conditions = ['is_active' => true];
            if ($chainFilter !== '') {
                $conditions['chain'] = $chainFilter;
            }
            // For near-me sort we need rows that actually have coordinates.
            if ($hasUserGeo) {
                $conditions[] = 'latitude IS NOT NULL';
                $conditions[] = 'longitude IS NOT NULL';
            }
            if ($q !== '') {
                $orConds = [
                    'cinema_name LIKE' => '%' . $q . '%',
                    'address LIKE' => '%' . $q . '%',
                    'cinema LIKE' => '%' . $q . '%',
                ];
                // 4-digit query -> treat it as a postcode lookup too.
                // Australian postcodes are exactly 4 digits; we store
                // them in cinema_sources.postcode (populated by
                // bin/cake enrich_cinema_postcodes). Without this, an
                // address that doesn't include the postcode string
                // (most Hoyts rows) wouldn't surface for queries like
                // "3000" even though we know the cinema is in the CBD.
                if (preg_match('/^\d{4}$/', $q)) {
                    $orConds['postcode'] = $q;
                }
                $conditions['OR'] = $orConds;
            }
            if ($stateFilter !== '') {
                $conditions['state_code'] = $stateFilter;
            }

            $query = $cinemaSourcesTable->find()->where($conditions);
            if ($hasUserGeo) {
                // Haversine in km (6371 = Earth radius in km). Computed in
                // SQL so we can ORDER BY without hydrating everything.
                $lat = (float)$userLat;
                $lng = (float)$userLng;
                $haversine = "(6371 * acos(cos(radians({$lat})) * cos(radians(latitude))"
                           . " * cos(radians(longitude) - radians({$lng}))"
                           . " + sin(radians({$lat})) * sin(radians(latitude))))";
                $query->select(['distance_km' => $haversine])->enableAutoFields(true)
                      ->orderByAsc('distance_km');
            } else {
                $query->orderBy(['chain' => 'ASC', 'cinema_name' => 'ASC']);
            }
            $cinemaRows = $query->all()->toList();

            // Data-driven accessibility badges: one DISTINCT query per page
            // load that tells us which caption types each cinema actually has
            // sessions for in the future. The hardcoded OC/♿/CC triple on
            // every card was lying — a Palace venue with no AD shown an AD-
            // capable icon; a Hoyts venue running a Sensory Screening next
            // week showed nothing about it.
            $captionTypesByCinema = [];
            $cinemaIds = array_map(fn($r) => (int)$r->id, $cinemaRows);
            if (!empty($cinemaIds)) {
                $movieSessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
                $now = date('Y-m-d H:i:s');
                $rows = $movieSessionsTable->find()
                    ->select(['cinema_source_id', 'caption_type'])
                    ->where([
                        'cinema_source_id IN' => $cinemaIds,
                        'session_start >='    => $now,
                        'caption_type !='     => '',
                    ])
                    ->distinct(['cinema_source_id', 'caption_type'])
                    ->all();
                foreach ($rows as $r) {
                    $cid = (int)$r->cinema_source_id;
                    $captionTypesByCinema[$cid] ??= [];
                    $captionTypesByCinema[$cid][] = (string)$r->caption_type;
                }
            }

            $cinemas = [];
            foreach ($cinemaRows as $row) {
                $cid = (int)$row->id;
                $cinemas[] = [
                    'id' => $cid,
                    'chain' => (string)($row->chain ?? ''),
                    'name' => (string)($row->cinema_name ?? ''),
                    'address' => (string)($row->address ?? ''),
                    'state_code' => (string)($row->state_code ?? ''),
                    'url' => (string)($row->cinema_url ?? ''),
                    'distance_km' => isset($row->distance_km) ? round((float)$row->distance_km, 1) : null,
                    'caption_types' => $captionTypesByCinema[$cid] ?? [],
                ];
            }

            $statesQuery = $cinemaSourcesTable->find()
                ->select(['state_code'])
                ->where(['state_code IS NOT NULL', 'state_code !=' => '', 'is_active' => true])
                ->distinct(['state_code'])
                ->orderBy(['state_code' => 'ASC'])
                ->all();

            $states = [];
            foreach ($statesQuery as $row) {
                $states[] = $row->state_code;
            }

            $authUser = $this->request->getSession()->read('Auth.user');
            $isLoggedIn = !empty($authUser['id']);
            $favouriteCinemaIds = [];

            if ($isLoggedIn) {
                try {
                    $favouritesTable = FactoryLocator::get('Table')->get('UserFavouriteCinemas');
                    $favouriteCinemaIds = $favouritesTable->find()
                        ->select(['cinema_source_id'])
                        ->where(['user_id' => (int)$authUser['id']])
                        ->all()
                        ->extract('cinema_source_id')
                        ->map(fn ($id) => (int)$id)
                        ->toList();
                } catch (\Throwable) {
                    $favouriteCinemaIds = [];
                }
            }

            $this->set(compact('cinemas', 'states', 'q', 'stateFilter', 'isLoggedIn', 'favouriteCinemaIds'));
        } catch (\Throwable $e) {
            \Cake\Log\Log::error($e->getMessage());
            $this->set('cinemas', []);
            $this->set('states', []);
            $this->set('q', '');
            $this->set('stateFilter', '');
            $this->set('isLoggedIn', false);
            $this->set('favouriteCinemaIds', []);
        }
    }
}
