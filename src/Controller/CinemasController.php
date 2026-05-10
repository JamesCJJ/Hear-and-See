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

            $conditions = ['is_active' => true];
            if ($chainFilter !== '') {
                $conditions['chain'] = $chainFilter;
            }
            if ($q !== '') {
                $conditions['OR'] = [
                    'cinema_name LIKE' => '%' . $q . '%',
                    'address LIKE' => '%' . $q . '%',
                    'cinema LIKE' => '%' . $q . '%',
                ];
            }
            if ($stateFilter !== '') {
                $conditions['state_code'] = $stateFilter;
            }

            $cinemaRows = $cinemaSourcesTable->find()
                ->where($conditions)
                ->orderBy(['chain' => 'ASC', 'cinema_name' => 'ASC'])
                ->all()
                ->toList();

            $cinemas = [];
            foreach ($cinemaRows as $row) {
                $cinemas[] = [
                    'id' => (int)$row->id,
                    'chain' => (string)($row->chain ?? ''),
                    'name' => (string)($row->cinema_name ?? ''),
                    'address' => (string)($row->address ?? ''),
                    'state_code' => (string)($row->state_code ?? ''),
                    'url' => (string)($row->cinema_url ?? ''),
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
