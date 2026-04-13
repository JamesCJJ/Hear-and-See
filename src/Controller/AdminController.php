<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\FactoryLocator;
use Cake\Http\Exception\NotFoundException;

class AdminController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
    }

    private function requireAdmin(): array
    {
        $authUser = (array)$this->request->getSession()->read('Auth.user');
        if (!$authUser) {
            $this->Flash->error('Please log in to access the admin area.');
            $this->redirect(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login', 'scope' => 'admin']])->send();
            exit;
        }

        if (($authUser['role'] ?? 'user') !== 'admin') {
            $this->Flash->error('Admin access only.');
            $this->redirect(['controller' => 'Users', 'action' => 'dashboard'])->send();
            exit;
        }

        return $authUser;
    }

    public function content()
    {
        $authUser = $this->requireAdmin();
        $contentBlocks = FactoryLocator::get('Table')->get('ContentBlocks');

        $blocks = $contentBlocks->find()
            ->orderByAsc('sort_order')
            ->orderByAsc('title')
            ->all()
            ->toList();

        $this->set(compact('authUser', 'blocks'));
    }

    public function addContent()
    {
        $this->requireAdmin();
        $contentBlocks = FactoryLocator::get('Table')->get('ContentBlocks');
        $block = $contentBlocks->newEmptyEntity();

        if ($this->request->is(['post', 'put'])) {
            $block = $contentBlocks->patchEntity($block, $this->request->getData(), [
                'fields' => ['block_key', 'title', 'content', 'content_type', 'is_active', 'sort_order'],
            ]);

            if ($contentBlocks->save($block)) {
                $this->Flash->success('Content block created successfully.');
                return $this->redirect(['action' => 'content']);
            }
            $this->Flash->error('Unable to create the content block. Please check the fields.');
        }

        $this->set(compact('block'));
        $this->render('content_form');
    }

    public function editContent(int $id)
    {
        $this->requireAdmin();
        $contentBlocks = FactoryLocator::get('Table')->get('ContentBlocks');
        $block = $contentBlocks->find()->where(['id' => $id])->first();
        if (!$block) {
            throw new NotFoundException('Content block not found.');
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $block = $contentBlocks->patchEntity($block, $this->request->getData(), [
                'fields' => ['block_key', 'title', 'content', 'content_type', 'is_active', 'sort_order'],
            ]);

            if ($contentBlocks->save($block)) {
                $this->Flash->success('Content block updated successfully.');
                return $this->redirect(['action' => 'content']);
            }
            $this->Flash->error('Unable to update the content block.');
        }

        $this->set(compact('block'));
        $this->render('content_form');
    }

    public function deleteContent(int $id)
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $contentBlocks = FactoryLocator::get('Table')->get('ContentBlocks');
        $block = $contentBlocks->find()->where(['id' => $id])->first();
        if (!$block) {
            throw new NotFoundException('Content block not found.');
        }

        if ($contentBlocks->delete($block)) {
            $this->Flash->success('Content block deleted.');
        } else {
            $this->Flash->error('Unable to delete that content block.');
        }

        return $this->redirect(['action' => 'content']);
    }

    public function sessions()
    {
        $authUser = $this->requireAdmin();
        $sessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
        $moviesTable = FactoryLocator::get('Table')->get('Movies');
        $cinemasTable = FactoryLocator::get('Table')->get('CinemaSources');

        $q = trim((string)$this->request->getQuery('q', ''));
        $caption = trim((string)$this->request->getQuery('caption', ''));
        $cinemaId = trim((string)$this->request->getQuery('cinema_id', ''));
        $date = trim((string)$this->request->getQuery('date', ''));

        $conditions = [];
        if ($caption !== '') {
            $conditions['MovieSessions.caption_type LIKE'] = '%' . $caption . '%';
        }
        if ($cinemaId !== '' && ctype_digit($cinemaId)) {
            $conditions['MovieSessions.cinema_source_id'] = (int)$cinemaId;
        }
        if ($date !== '') {
            $conditions['MovieSessions.session_date'] = $date;
        }

        $query = $sessionsTable->find()
            ->contain(['Movies', 'CinemaSources'])
            ->where($conditions);

        if ($q !== '') {
            $query->matching('Movies', function ($mq) use ($q) {
                return $mq->where(['Movies.title LIKE' => '%' . $q . '%']);
            });
        }

        $sessions = $query
            ->orderByAsc('MovieSessions.session_start')
            ->limit(200)
            ->all()
            ->toList();

        $movies = $moviesTable->find('list', keyField: 'id', valueField: 'title')
            ->orderByAsc('title')
            ->toArray();
        $cinemas = $cinemasTable->find('list', keyField: 'id', valueField: 'cinema_name')
            ->where(['is_active' => true])
            ->orderByAsc('cinema_name')
            ->toArray();

        $this->set(compact('authUser', 'sessions', 'movies', 'cinemas', 'q', 'caption', 'cinemaId', 'date'));
    }

    public function addSession()
    {
        $this->requireAdmin();
        $sessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
        $moviesTable = FactoryLocator::get('Table')->get('Movies');
        $cinemasTable = FactoryLocator::get('Table')->get('CinemaSources');
        $session = $sessionsTable->newEmptyEntity();

        if ($this->request->is(['post', 'put'])) {
            $data = $this->normaliseSessionInput($this->request->getData());
            $session = $sessionsTable->patchEntity($session, $data);
            if ($sessionsTable->save($session)) {
                $this->Flash->success('Session added successfully.');
                return $this->redirect(['action' => 'sessions']);
            }
            $this->Flash->error('Unable to add the session. Check that movie, cinema and time are valid.');
        }

        $movies = $moviesTable->find('list', keyField: 'id', valueField: 'title')->orderByAsc('title')->toArray();
        $cinemas = $cinemasTable->find('list', keyField: 'id', valueField: 'cinema_name')->where(['is_active' => true])->orderByAsc('cinema_name')->toArray();
        $this->set(compact('session', 'movies', 'cinemas'));
        $this->render('session_form');
    }

    public function editSession(int $id)
    {
        $this->requireAdmin();
        $sessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
        $moviesTable = FactoryLocator::get('Table')->get('Movies');
        $cinemasTable = FactoryLocator::get('Table')->get('CinemaSources');
        $session = $sessionsTable->find()->where(['id' => $id])->first();
        if (!$session) {
            throw new NotFoundException('Session not found.');
        }

        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = $this->normaliseSessionInput($this->request->getData());
            $session = $sessionsTable->patchEntity($session, $data);
            if ($sessionsTable->save($session)) {
                $this->Flash->success('Session updated successfully.');
                return $this->redirect(['action' => 'sessions']);
            }
            $this->Flash->error('Unable to update the session.');
        }

        $movies = $moviesTable->find('list', keyField: 'id', valueField: 'title')->orderByAsc('title')->toArray();
        $cinemas = $cinemasTable->find('list', keyField: 'id', valueField: 'cinema_name')->where(['is_active' => true])->orderByAsc('cinema_name')->toArray();
        $this->set(compact('session', 'movies', 'cinemas'));
        $this->render('session_form');
    }

    public function deleteSession(int $id)
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $sessionsTable = FactoryLocator::get('Table')->get('MovieSessions');
        $session = $sessionsTable->find()->where(['id' => $id])->first();
        if (!$session) {
            throw new NotFoundException('Session not found.');
        }

        if ($sessionsTable->delete($session)) {
            $this->Flash->success('Session deleted.');
        } else {
            $this->Flash->error('Unable to delete that session.');
        }

        return $this->redirect(['action' => 'sessions']);
    }

    private function normaliseSessionInput(array $data): array
    {
        $date = (string)($data['session_date'] ?? '');
        $time = (string)($data['session_time'] ?? '');
        $sessionStart = $date . ' ' . $time . ':00';
        $dt = new \DateTime($sessionStart);

        return [
            'movie_id' => (int)($data['movie_id'] ?? 0),
            'cinema_source_id' => (int)($data['cinema_source_id'] ?? 0),
            'chain' => (string)($data['chain'] ?? 'Event'),
            'caption_type' => (string)($data['caption_type'] ?? ''),
            'session_start' => $dt->format('Y-m-d H:i:s'),
            'session_date' => $dt->format('Y-m-d'),
            'session_time_display' => $dt->format('g:i A'),
            'session_day' => $dt->format('D'),
            'booking_url' => (string)($data['booking_url'] ?? ''),
            'iso_date_t' => $dt->format('Y-m-d\\TH:i:s'),
            'is_accessible' => !empty($data['is_accessible']) ? 1 : 0,
        ];
    }
}
