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
            $response = $this->redirect(['controller' => 'Users', 'action' => 'auth', '?' => ['mode' => 'login', 'scope' => 'admin']]);
            (new \Cake\Http\ResponseEmitter())->emit($response);
            exit;
        }

        if (($authUser['role'] ?? 'user') !== 'admin') {
            $this->Flash->error('Admin access only.');
            $response = $this->redirect(['controller' => 'Users', 'action' => 'dashboard']);
            (new \Cake\Http\ResponseEmitter())->emit($response);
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

    /**
     * Sessions table - read-only Tabulator view + xlsx round-trip.
     * Embedded into the WP admin shell via ?embed=1.
     */
    public function sessionsTable(): void
    {
        $this->requireAdmin();
    }

    public function sessionsTableData(): \Cake\Http\Response
    {
        $this->requireAdmin();
        ini_set('memory_limit', '512M');
        set_time_limit(120);
        // Stream through SQL with explicit joins, no entity hydration.
        $rows = FactoryLocator::get('Table')->get('MovieSessions')
            ->find()
            ->select([
                'id'                   => 'MovieSessions.id',
                'movie_id'             => 'MovieSessions.movie_id',
                'movie_title'          => 'Movies.title',
                'cinema_source_id'     => 'MovieSessions.cinema_source_id',
                'cinema_name'          => 'CinemaSources.cinema_name',
                'chain'                => 'MovieSessions.chain',
                'caption_type'         => 'MovieSessions.caption_type',
                'session_date'         => 'MovieSessions.session_date',
                'session_time_display' => 'MovieSessions.session_time_display',
                'session_start'        => 'MovieSessions.session_start',
                'booking_url'          => 'MovieSessions.booking_url',
                'is_accessible'        => 'MovieSessions.is_accessible',
            ])
            ->leftJoinWith('Movies')
            ->leftJoinWith('CinemaSources')
            ->orderByAsc('MovieSessions.session_start')
            ->disableHydration();

        $out = [];
        foreach ($rows as $r) {
            $r['session_date']  = $r['session_date'] instanceof \DateTimeInterface ? $r['session_date']->format('Y-m-d') : (string)$r['session_date'];
            $r['session_start'] = $r['session_start'] instanceof \DateTimeInterface ? $r['session_start']->format('Y-m-d H:i') : (string)$r['session_start'];
            $r['is_accessible'] = (int)$r['is_accessible'];
            $out[] = $r;
        }

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($out, JSON_UNESCAPED_SLASHES));
    }

    public function sessionsTableExport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        ini_set('memory_limit', '512M');
        set_time_limit(180);
        // Lightweight query: explicit columns, JOINs, no entity hydration.
        $rows = FactoryLocator::get('Table')->get('MovieSessions')
            ->find()
            ->select([
                'id'                   => 'MovieSessions.id',
                'movie_id'             => 'MovieSessions.movie_id',
                'movie_title'          => 'Movies.title',
                'cinema_source_id'     => 'MovieSessions.cinema_source_id',
                'cinema_name'          => 'CinemaSources.cinema_name',
                'chain'                => 'MovieSessions.chain',
                'caption_type'         => 'MovieSessions.caption_type',
                'session_date'         => 'MovieSessions.session_date',
                'session_time_display' => 'MovieSessions.session_time_display',
                'session_start'        => 'MovieSessions.session_start',
                'booking_url'          => 'MovieSessions.booking_url',
                'is_accessible'        => 'MovieSessions.is_accessible',
            ])
            ->leftJoinWith('Movies')
            ->leftJoinWith('CinemaSources')
            ->orderByAsc('MovieSessions.session_start')
            ->disableHydration();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sessions');

        $headers = [
            'id', 'movie_id', 'movie_title', 'cinema_source_id', 'cinema_name',
            'chain', 'caption_type', 'session_date', 'session_time_display',
            'session_start', 'booking_url', 'is_accessible',
        ];

        // setCellValue is lower-overhead than fromArray on huge sheets.
        foreach ($headers as $ci => $h) {
            $sheet->setCellValue([$ci + 1, 1], $h);
        }

        // Force the date/time-shaped columns to STRING cells so Excel
        // doesn't auto-coerce them on open + save. Otherwise "7:30 PM"
        // in session_time_display becomes a time-typed cell that
        // serialises as 0.8125 (= 19:30 as a fraction of a day) when
        // the admin re-uploads, and the importer can't tell what they
        // meant. The validator now copes either way, but exporting as
        // strings means the round-trip is byte-identical.
        $stringTypedCols = ['H', 'I', 'J']; // session_date, time_display, start
        $rowIdx = 2;
        foreach ($rows as $r) {
            $sd = $r['session_date']  instanceof \DateTimeInterface ? $r['session_date']->format('Y-m-d')      : (string)$r['session_date'];
            $ss = $r['session_start'] instanceof \DateTimeInterface ? $r['session_start']->format('Y-m-d H:i') : (string)$r['session_start'];
            $cells = [
                (int)$r['id'],
                (int)$r['movie_id'],
                (string)$r['movie_title'],
                (int)$r['cinema_source_id'],
                (string)$r['cinema_name'],
                (string)$r['chain'],
                (string)$r['caption_type'],
                $sd,
                (string)$r['session_time_display'],
                $ss,
                (string)$r['booking_url'],
                (int)$r['is_accessible'],
            ];
            foreach ($cells as $ci => $v) {
                $col = chr(ord('A') + $ci);
                if (in_array($col, $stringTypedCols, true)) {
                    $sheet->setCellValueExplicit(
                        [$ci + 1, $rowIdx],
                        (string)$v,
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                    );
                } else {
                    $sheet->setCellValue([$ci + 1, $rowIdx], $v);
                }
            }
            $rowIdx++;
        }

        $sheet->freezePane('A2');
        // Fixed widths instead of setAutoSize, autosize is O(rows*cols)
        // and blows the memory budget on 10k+ rows.
        $widths = ['A' => 7, 'B' => 9, 'C' => 30, 'D' => 13, 'E' => 25,
                   'F' => 10, 'G' => 18, 'H' => 12, 'I' => 13, 'J' => 18,
                   'K' => 50, 'L' => 11];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $filename = 'sessions-' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $body = ob_get_clean();

        return $this->response
            ->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($body);
    }

    public function sessionsTableImport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $file = $this->request->getUploadedFile('file');
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->jsonResponse(400, ['error' => 'No file uploaded']);
        }

        $tmp = $file->getStream()->getMetadata('uri');
        $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));

        try {
            $reader = $ext === 'csv'
                ? new \PhpOffice\PhpSpreadsheet\Reader\Csv()
                : new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            // setReadDataOnly skips style + formula parsing - much lighter
            // on memory for the 20k+ row session sheets.
            $reader->setReadDataOnly(true);
            $rowsRead = $reader->load($tmp)->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            return $this->jsonResponse(400, ['error' => 'Could not parse file: ' . $e->getMessage()]);
        }

        // Phase 4: same validator the B2B path uses. Admin path passes
        // null pinnedCinemaId so the spreadsheet's own cinema_source_id
        // is honoured (admins can edit any cinema's data), and strict=false
        // so a single bad row doesn't tank a 2000-row import. The bad
        // rows come back in `errors` for the operator to fix in a later
        // upload.
        $validator = new \App\Service\SessionsImportValidator(null, strict: false);
        $result    = $validator->validate($rowsRead);

        // Lenient mode: ok is false only when there's literally nothing
        // to apply (zero valid rows OR a header-level problem). Per-row
        // errors alone don't fail the request.
        if (!$result['ok'] && empty($result['rows'])) {
            return $this->jsonResponse(400, [
                'error'  => empty($result['errors'])
                    ? 'Validation failed. Fix the file and resubmit.'
                    : 'Every row in the file failed validation. See errors for details.',
                'errors' => $result['errors'],
            ]);
        }

        // Full-replace scope: the xlsx is canonical for the entire
        // movie_sessions table. Any row in the DB whose id isn't in the
        // upload (valid OR invalid) gets deleted. We use seen_ids - not
        // just successfully-validated row ids - so a row that's in the
        // sheet but has e.g. a malformed date doesn't get deleted from
        // the DB just because the operator's getting around to fixing it.
        $tbl = FactoryLocator::get('Table')->get('MovieSessions');
        $seenIds = array_map('intval', $result['seen_ids'] ?? []);

        $currentIds = $tbl->find()
            ->select(['id'])
            ->disableHydration()
            ->all()
            ->extract('id')
            ->toList();
        $currentIds = array_map('intval', $currentIds);

        $deleteIds   = array_values(array_diff($currentIds, $seenIds));
        $wouldInsert = count(array_filter($result['rows'], fn ($r) => (int)($r['id'] ?? 0) === 0));
        $wouldUpdate = count(array_filter($result['rows'], fn ($r) => (int)($r['id'] ?? 0) > 0));
        $wouldDelete = count($deleteIds);
        $wouldSkip   = count($result['errors']);

        if (!$this->request->getData('apply')) {
            return $this->jsonResponse(200, [
                'dry_run'      => true,
                'would_insert' => $wouldInsert,
                'would_update' => $wouldUpdate,
                'would_delete' => $wouldDelete,
                'would_skip'   => $wouldSkip,
                'errors'       => $result['errors'],
            ]);
        }

        $created = 0; $updated = 0; $deleted = 0; $errors = [];
        $conn = $tbl->getConnection();

        try {
            $conn->begin();
            foreach ($result['rows'] as $i => $rec) {
                $id = (int)($rec['id'] ?? 0);
                if ($id > 0) {
                    $entity = $tbl->find()->where(['id' => $id])->first();
                    if (!$entity) {
                        $errors[] = "Row " . ($i + 2) . ": id $id not found, skipped";
                        continue;
                    }
                    $tbl->patchEntity($entity, $rec, ['accessibleFields' => [
                        'movie_id' => true, 'cinema_source_id' => true, 'caption_type' => true,
                        'session_date' => true, 'session_time_display' => true,
                        'session_start' => true, 'session_day' => true, 'iso_date_t' => true,
                        'booking_url' => true, 'is_accessible' => true,
                    ]]);
                    $tbl->saveOrFail($entity);
                    $updated++;
                } else {
                    $entity = $tbl->newEntity($rec, ['accessibleFields' => [
                        'movie_id' => true, 'cinema_source_id' => true, 'caption_type' => true,
                        'session_date' => true, 'session_time_display' => true,
                        'session_start' => true, 'session_day' => true, 'iso_date_t' => true,
                        'booking_url' => true, 'is_accessible' => true, 'chain' => true,
                    ]]);
                    if (empty($entity->chain)) {
                        $cs = FactoryLocator::get('Table')->get('CinemaSources')
                            ->find()->where(['id' => (int)$rec['cinema_source_id']])->first();
                        if ($cs) $entity->chain = $cs->chain;
                    }
                    $tbl->saveOrFail($entity);
                    $created++;
                }
            }
            if ($deleteIds) {
                $deleted = $tbl->deleteAll(['id IN' => $deleteIds]);
            }
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            return $this->jsonResponse(500, ['error' => 'Apply failed: ' . $e->getMessage()]);
        }

        return $this->jsonResponse(200, [
            'created' => $created,
            'updated' => $updated,
            'deleted' => $deleted,
            // skipped = row-level validation rejects from the lenient pass.
            // errors  = post-apply failures (rare; rolled-back transactions
            //           never reach this point since they throw).
            'skipped' => $result['errors'],
            'errors'  => $errors,
        ]);
    }

    /**
     * Read-only Tabulator views over selected tables. Embedded into the
     * WP admin shell. Each view has an HTML page (admin/<kind>-table)
     * and a JSON sidekick (admin/<kind>-table.json).
     */
    public function moviesTable(): void { $this->requireAdmin(); }
    public function cinemasTable(): void { $this->requireAdmin(); }
    public function membersTable(): void { $this->requireAdmin(); }

    public function moviesTableExport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $rows = FactoryLocator::get('Table')->get('Movies')
            ->find()
            ->select(['id', 'source_chain', 'title', 'slug', 'release_year', 'release_date', 'poster_url'])
            ->orderByAsc('title')
            ->disableHydration();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Movies');

        $headers = ['id', 'source_chain', 'title', 'slug', 'release_year', 'release_date', 'poster_url'];
        foreach ($headers as $ci => $h) {
            $sheet->setCellValue([$ci + 1, 1], $h);
        }

        $rowIdx = 2;
        foreach ($rows as $r) {
            $rd = $r['release_date'];
            $rdStr = $rd instanceof \DateTimeInterface ? $rd->format('Y-m-d') : (string)$rd;
            $cells = [
                (int)$r['id'],
                (string)$r['source_chain'],
                (string)$r['title'],
                (string)$r['slug'],
                $r['release_year'] !== null ? (int)$r['release_year'] : '',
                $rdStr,
                (string)$r['poster_url'],
            ];
            foreach ($cells as $ci => $v) {
                $sheet->setCellValue([$ci + 1, $rowIdx], $v);
            }
            $rowIdx++;
        }

        $sheet->freezePane('A2');
        $widths = ['A' => 7, 'B' => 14, 'C' => 36, 'D' => 30, 'E' => 13, 'F' => 14, 'G' => 60];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $filename = 'movies-' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $body = ob_get_clean();

        return $this->response
            ->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($body);
    }

    public function moviesTableData(): \Cake\Http\Response
    {
        $this->requireAdmin();
        ini_set('memory_limit', '256M');

        $rows = FactoryLocator::get('Table')->get('Movies')
            ->find()
            ->select(['id', 'source_chain', 'title', 'slug', 'release_year', 'release_date', 'poster_url'])
            ->orderByAsc('title')
            ->disableHydration();

        $out = [];
        foreach ($rows as $r) {
            $rd = $r['release_date'];
            $r['release_date'] = $rd instanceof \DateTimeInterface ? $rd->format('Y-m-d') : (string)$rd;
            $r['has_poster']   = !empty($r['poster_url']) ? 1 : 0;
            $out[] = $r;
        }

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($out, JSON_UNESCAPED_SLASHES));
    }

    public function cinemasTableExport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        ini_set('memory_limit', '256M');
        set_time_limit(120);

        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->select(['id', 'chain', 'state_code', 'cinema_name', 'address', 'cinema_url', 'is_active'])
            ->orderByAsc('chain')
            ->orderByAsc('cinema_name')
            ->disableHydration();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cinemas');

        $headers = ['id', 'chain', 'state_code', 'cinema_name', 'address', 'cinema_url', 'is_active'];
        foreach ($headers as $ci => $h) {
            $sheet->setCellValue([$ci + 1, 1], $h);
        }

        $rowIdx = 2;
        foreach ($rows as $r) {
            $cells = [
                (int)$r['id'],
                (string)$r['chain'],
                (string)$r['state_code'],
                (string)$r['cinema_name'],
                (string)$r['address'],
                (string)$r['cinema_url'],
                (int)$r['is_active'],
            ];
            foreach ($cells as $ci => $v) {
                $sheet->setCellValue([$ci + 1, $rowIdx], $v);
            }
            $rowIdx++;
        }

        $sheet->freezePane('A2');
        $widths = ['A' => 7, 'B' => 14, 'C' => 10, 'D' => 30, 'E' => 50, 'F' => 50, 'G' => 10];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $filename = 'cinemas-' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $body = ob_get_clean();

        return $this->response
            ->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($body);
    }

    public function cinemasTableData(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $rows = FactoryLocator::get('Table')->get('CinemaSources')
            ->find()
            ->select(['id', 'chain', 'state_code', 'cinema_name', 'address', 'is_active', 'cinema_url'])
            ->orderByAsc('chain')
            ->orderByAsc('cinema_name')
            ->disableHydration();
        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($rows->toArray(), JSON_UNESCAPED_SLASHES));
    }

    /**
     * User manager (renamed from members; new endpoints layered on).
     */
    public function userManager(): void { $this->requireAdmin(); }

    public function userManagerExport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $rows = FactoryLocator::get('Table')->get('Users')
            ->find()
            ->select(['id', 'name', 'email', 'role', 'created'])
            ->orderByDesc('created')
            ->disableHydration();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Users');

        $headers = ['id', 'name', 'email', 'role', 'created'];
        foreach ($headers as $ci => $h) {
            $sheet->setCellValue([$ci + 1, 1], $h);
        }
        $rowIdx = 2;
        foreach ($rows as $r) {
            $c = $r['created'];
            $cStr = $c instanceof \DateTimeInterface ? $c->format('Y-m-d') : (string)$c;
            $cells = [(int)$r['id'], (string)$r['name'], (string)$r['email'], (string)$r['role'], $cStr];
            foreach ($cells as $ci => $v) {
                $sheet->setCellValue([$ci + 1, $rowIdx], $v);
            }
            $rowIdx++;
        }
        $sheet->freezePane('A2');
        foreach (['A' => 7, 'B' => 26, 'C' => 32, 'D' => 12, 'E' => 14] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $filename = 'users-' . date('Y-m-d') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $body = ob_get_clean();
        return $this->response
            ->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->withStringBody($body);
    }

    /**
     * POST /admin/user-manager/reset-link  body: { user_id }
     * Generates a fresh password_reset_token + 1h expiry and emails the
     * user a /reset-password/<token> link via UserNotificationMailer.
     */
    public function userManagerResetLink(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);

        $uid = (int)$this->request->getData('user_id');
        if ($uid <= 0) return $this->jsonResponse(400, ['error' => 'user_id required']);

        $users = FactoryLocator::get('Table')->get('Users');
        $user  = $users->find()->where(['id' => $uid])->first();
        if (!$user) return $this->jsonResponse(404, ['error' => 'User not found']);

        $token = bin2hex(random_bytes(32));
        $user->password_reset_token   = $token;
        $user->password_reset_expires = \Cake\I18n\DateTime::now()->addHours(1);
        $users->saveOrFail($user);

        // Reset URL points at the WP /reset-password/ page. App.publicUrl
        // config wins; fall back to X-Forwarded-Host then request URI host.
        $publicUrl = (string)\Cake\Core\Configure::read('App.publicUrl', '');
        if ($publicUrl === '') {
            $req = $this->request;
            $uri = $req->getUri();
            $publicHost = $req->getHeaderLine('X-Forwarded-Host') ?: $uri->getHost();
            $publicScheme = $req->getHeaderLine('X-Forwarded-Proto') ?: $uri->getScheme();
            $publicUrl = $publicScheme . '://' . $publicHost;
        }
        $resetUrl = rtrim($publicUrl, '/') . '/reset-password/?token=' . urlencode($token);

        $sent = false;
        $error = null;
        try {
            (new \App\Mailer\UserNotificationMailer('default'))->send('passwordReset', [$user, $resetUrl]);
            $sent = true;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return $this->jsonResponse(200, [
            'ok'         => true,
            'sent'       => $sent,
            'reset_url'  => $resetUrl,
            'mail_error' => $error,
            'expires_in' => '1 hour',
        ]);
    }

    /**
     * POST /admin/user-manager/delete  body: { user_id }
     * Hard-deletes user + cascades to user_saved_movies, user_favourite_cinemas, user_preferences.
     * Refuses self-delete and last-admin delete.
     */
    public function userManagerDelete(): \Cake\Http\Response
    {
        $authUser = $this->requireAdmin();
        $this->request->allowMethod(['post']);

        $uid = (int)$this->request->getData('user_id');
        if ($uid <= 0) return $this->jsonResponse(400, ['error' => 'user_id required']);
        if ($uid === (int)($authUser['id'] ?? 0)) {
            return $this->jsonResponse(400, ['error' => 'Cannot delete your own account.']);
        }

        $users = FactoryLocator::get('Table')->get('Users');
        $user  = $users->find()->where(['id' => $uid])->first();
        if (!$user) return $this->jsonResponse(404, ['error' => 'User not found']);

        if ((string)$user->role === 'admin') {
            $adminCount = $users->find()->where(['role' => 'admin'])->count();
            if ($adminCount <= 1) {
                return $this->jsonResponse(400, ['error' => 'Cannot delete the last admin.']);
            }
        }

        $conn = $users->getConnection();
        $conn->begin();
        try {
            $conn->execute('DELETE FROM user_saved_movies WHERE user_id = ?', [$uid]);
            $conn->execute('DELETE FROM user_favourite_cinemas WHERE user_id = ?', [$uid]);
            $conn->execute('DELETE FROM user_preferences WHERE user_id = ?', [$uid]);
            $users->delete($user);
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            return $this->jsonResponse(500, ['error' => $e->getMessage()]);
        }

        return $this->jsonResponse(200, ['ok' => true, 'deleted' => $uid]);
    }

    /**
     * POST /admin/user-manager/create  body: { name, email, role, password? }
     * Creates a new account. If password is omitted, generates a random 12-char one
     * and returns it (admin hands it over IRL or uses the reset-link flow).
     */
    public function userManagerCreate(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);

        $name  = trim((string)$this->request->getData('name'));
        $email = trim((string)$this->request->getData('email'));
        $role  = trim((string)$this->request->getData('role'));
        $password = (string)$this->request->getData('password', '');

        if ($name === '' || $email === '' || $role === '') {
            return $this->jsonResponse(400, ['error' => 'name, email, role required']);
        }
        if (!in_array($role, ['user', 'admin', 'cinema'], true)) {
            return $this->jsonResponse(400, ['error' => 'role must be user, admin or cinema']);
        }

        $users = FactoryLocator::get('Table')->get('Users');
        if ($users->exists(['email' => $email])) {
            return $this->jsonResponse(409, ['error' => 'An account with that email already exists.']);
        }

        $generated = false;
        if ($password === '') {
            $password = bin2hex(random_bytes(6)); // 12 hex chars
            $generated = true;
        }

        try {
            $user = $users->newEntity([
                'name'     => $name,
                'email'    => $email,
                'password' => $password, // UsersTable::beforeSave bcrypts
            ], ['validate' => true]);
            $user->set('role', $role, ['guard' => false]);
            $users->saveOrFail($user);
        } catch (\Throwable $e) {
            return $this->jsonResponse(400, ['error' => $e->getMessage()]);
        }

        return $this->jsonResponse(200, [
            'ok'        => true,
            'user_id'   => (int)$user->id,
            'password'  => $generated ? $password : null,
            'generated' => $generated,
        ]);
    }

    /**
     * Pending cinema applications - admin review queue.
     */
    public function cinemaApplications(): void { $this->requireAdmin(); }

    public function cinemaApplicationsData(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $rows = FactoryLocator::get('Table')->get('Users')
            ->find()
            ->contain(['CinemaSources'])
            ->where(['Users.role' => 'cinema', 'Users.status' => 'pending'])
            ->orderByDesc('Users.created')
            ->all();

        $out = [];
        foreach ($rows as $r) {
            $cs = $r->cinema_source ?? null;
            $created = $r->created;
            $out[] = [
                'user_id'        => (int)$r->id,
                'name'           => (string)$r->name,
                'email'          => (string)$r->email,
                'abn'            => (string)$r->abn,
                'cinema_name'    => $cs ? (string)$cs->cinema_name : '',
                'address'        => $cs ? (string)$cs->address : '',
                'state_code'     => $cs ? (string)$cs->state_code : '',
                'cinema_source_id' => $cs ? (int)$cs->id : null,
                'applied'        => $created instanceof \DateTimeInterface ? $created->format('Y-m-d H:i') : (string)$created,
            ];
        }
        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($out, JSON_UNESCAPED_SLASHES));
    }

    /**
     * POST /admin/cinema-applications/approve  body: { user_id }
     * Flips the user to status=active and the linked cinema_sources row
     * to is_active=1 so it shows up on /cinemas.
     */
    public function cinemaApplicationsApprove(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $uid = (int)$this->request->getData('user_id');
        if ($uid <= 0) return $this->jsonResponse(400, ['error' => 'user_id required']);

        $users = FactoryLocator::get('Table')->get('Users');
        $user  = $users->find()->where(['id' => $uid, 'role' => 'cinema', 'status' => 'pending'])->first();
        if (!$user) return $this->jsonResponse(404, ['error' => 'Pending application not found']);

        $user->set('status', 'active', ['guard' => false]);
        $users->saveOrFail($user);

        if ($user->cinema_source_id) {
            $cs = FactoryLocator::get('Table')->get('CinemaSources');
            $row = $cs->find()->where(['id' => $user->cinema_source_id])->first();
            if ($row) {
                $row->is_active = 1;
                $cs->saveOrFail($row);
            }
        }

        // Best-effort email. Failures don't roll back the approval.
        try {
            $body = "Hi " . $user->name . ","
                  . "\n\nYour Hear and See B2B application has been approved. "
                  . "You can sign in at https://staging.hearandsee.com.au/login/ to manage your cinema's data."
                  . "\n\nHear and See";
            $mailer = new \Cake\Mailer\Mailer('default');
            $mailer->setTo($user->email, $user->name)
                   ->setSubject('Your Hear and See application is approved')
                   ->deliver($body);
        } catch (\Throwable $e) { /* swallow */ }

        return $this->jsonResponse(200, ['ok' => true, 'user_id' => $uid]);
    }

    /**
     * POST /admin/cinema-applications/reject  body: { user_id, reason? }
     * Per spec: delete the account entirely so the applicant can re-apply.
     * The associated pending cinema_sources row is also removed.
     */
    public function cinemaApplicationsReject(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $uid = (int)$this->request->getData('user_id');
        $reason = trim((string)$this->request->getData('reason', ''));
        if ($uid <= 0) return $this->jsonResponse(400, ['error' => 'user_id required']);

        $users = FactoryLocator::get('Table')->get('Users');
        $user  = $users->find()->where(['id' => $uid, 'role' => 'cinema', 'status' => 'pending'])->first();
        if (!$user) return $this->jsonResponse(404, ['error' => 'Pending application not found']);

        $email = (string)$user->email;
        $name  = (string)$user->name;
        $csid  = $user->cinema_source_id;

        // Snapshot for email before delete.
        $conn = $users->getConnection();
        $conn->begin();
        try {
            if ($csid) {
                $conn->execute('DELETE FROM cinema_sources WHERE id = ? AND is_active = 0', [$csid]);
            }
            $users->delete($user);
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            return $this->jsonResponse(500, ['error' => $e->getMessage()]);
        }

        try {
            $body = "Hi " . $name . ","
                  . "\n\nWe were not able to approve your Hear and See B2B application this time."
                  . ($reason !== '' ? "\n\nReason: " . $reason : '')
                  . "\n\nYou are welcome to re-apply with updated information at any time."
                  . "\n\nHear and See";
            $mailer = new \Cake\Mailer\Mailer('default');
            $mailer->setTo($email, $name)
                   ->setSubject('Your Hear and See application')
                   ->deliver($body);
        } catch (\Throwable $e) { /* swallow */ }

        return $this->jsonResponse(200, ['ok' => true, 'deleted_user_id' => $uid]);
    }

    private function jsonResponse(int $status, array $body): \Cake\Http\Response
    {
        return $this->response
            ->withType('application/json')
            ->withStatus($status)
            ->withStringBody(json_encode($body, JSON_UNESCAPED_SLASHES));
    }

    public function membersTableData(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $rows = FactoryLocator::get('Table')->get('Users')
            ->find()
            ->select(['id', 'name', 'email', 'role', 'created'])
            ->orderByDesc('created')
            ->disableHydration();
        $out = [];
        foreach ($rows as $r) {
            $c = $r['created'];
            $r['created'] = $c instanceof \DateTimeInterface ? $c->format('Y-m-d') : (string)$c;
            $out[] = $r;
        }
        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($out, JSON_UNESCAPED_SLASHES));
    }

    private function normaliseSessionInput(array $data): array
    {
        $date = (string)($data['session_date'] ?? '');
        $time = trim((string)($data['session_time'] ?? ''));
        // Tolerate both 'HH:MM' and 'HH:MM:SS' (browsers submit one or the
        // other depending on the time input's step / locale). The old
        // code unconditionally appended ':00' which produced '22:00:00:00'
        // when seconds were already there.
        if ($time !== '' && substr_count($time, ':') < 2) {
            $time .= ':00';
        }
        $sessionStart = trim($date . ' ' . $time);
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

    /* ───────────────── Change requests (B2B queue) ─────────────────
       B2B operators submit proposed changes via /api/b2b/sessions/import.
       Admins review them here. Approval applies the payload to the live
       MovieSessions rows; rejection just records a note + emails the operator. */

    public function changeRequests(): void { $this->requireAdmin(); }

    public function changeRequestsData(): \Cake\Http\Response
    {
        $this->requireAdmin();

        $rows = FactoryLocator::get('Table')->get('B2bChangeRequests')
            ->find()
            ->select([
                'id'               => 'B2bChangeRequests.id',
                'user_id'          => 'B2bChangeRequests.user_id',
                'submitter_email'  => 'Users.email',
                'submitter_name'   => 'Users.name',
                'cinema_source_id' => 'B2bChangeRequests.cinema_source_id',
                'cinema_name'      => 'CinemaSources.cinema_name',
                'entity_type'      => 'B2bChangeRequests.entity_type',
                'summary'          => 'B2bChangeRequests.summary',
                'status'           => 'B2bChangeRequests.status',
                'admin_note'       => 'B2bChangeRequests.admin_note',
                'reviewed_at'      => 'B2bChangeRequests.reviewed_at',
                'created'          => 'B2bChangeRequests.created',
            ])
            ->leftJoinWith('Users')
            ->leftJoinWith('CinemaSources')
            ->orderByDesc('B2bChangeRequests.created')
            ->disableHydration();

        $out = [];
        foreach ($rows as $r) {
            $r['created']     = $r['created']     instanceof \DateTimeInterface ? $r['created']->format('Y-m-d H:i')     : (string)$r['created'];
            $r['reviewed_at'] = $r['reviewed_at'] instanceof \DateTimeInterface ? $r['reviewed_at']->format('Y-m-d H:i') : ($r['reviewed_at'] === null ? null : (string)$r['reviewed_at']);
            $out[] = $r;
        }
        return $this->response->withType('application/json')->withStringBody(json_encode($out, JSON_UNESCAPED_SLASHES));
    }

    /**
     * GET /admin/change-requests/{id}.json
     * Returns the full payload so the admin UI can render a diff.
     */
    public function changeRequestsDetail(int $id): \Cake\Http\Response
    {
        $this->requireAdmin();

        $tbl = FactoryLocator::get('Table')->get('B2bChangeRequests');
        $row = $tbl->find()
            ->where(['B2bChangeRequests.id' => $id])
            ->contain(['Users', 'CinemaSources'])
            ->first();
        if (!$row) {
            return $this->response->withType('application/json')->withStatus(404)
                ->withStringBody(json_encode(['error' => 'Not found']));
        }

        $payload = json_decode((string)$row->payload, true) ?: [];

        // Pull current state of each id in payload so the UI can show
        // before/after. Inserts have no "before".
        $current = [];
        if ($row->entity_type === 'cinemas') {
            $ids = array_values(array_filter(array_column($payload, 'id'), fn($v) => $v > 0));
            if ($ids) {
                $cur = FactoryLocator::get('Table')->get('CinemaSources')
                    ->find()
                    ->where(['id IN' => $ids])
                    ->select(['id', 'chain', 'state_code', 'cinema_name', 'address', 'cinema_url', 'is_active'])
                    ->disableHydration();
                foreach ($cur as $c) {
                    $current[(int)$c['id']] = $c;
                }
            }
        } elseif ($row->entity_type === 'sessions') {
            $ids = array_values(array_filter(array_column($payload, 'id'), fn($v) => $v > 0));
            if ($ids) {
                $cur = FactoryLocator::get('Table')->get('MovieSessions')
                    ->find()
                    ->where(['MovieSessions.id IN' => $ids, 'MovieSessions.cinema_source_id' => $row->cinema_source_id])
                    ->select([
                        'id'                   => 'MovieSessions.id',
                        'movie_id'             => 'MovieSessions.movie_id',
                        'movie_title'          => 'Movies.title',
                        'caption_type'         => 'MovieSessions.caption_type',
                        'session_date'         => 'MovieSessions.session_date',
                        'session_time_display' => 'MovieSessions.session_time_display',
                        'session_start'        => 'MovieSessions.session_start',
                        'booking_url'          => 'MovieSessions.booking_url',
                        'is_accessible'        => 'MovieSessions.is_accessible',
                    ])
                    ->leftJoinWith('Movies')
                    ->disableHydration();
                foreach ($cur as $c) {
                    $c['session_date']  = $c['session_date']  instanceof \DateTimeInterface ? $c['session_date']->format('Y-m-d')      : (string)$c['session_date'];
                    $c['session_start'] = $c['session_start'] instanceof \DateTimeInterface ? $c['session_start']->format('Y-m-d H:i') : (string)$c['session_start'];
                    $current[(int)$c['id']] = $c;
                }
            }
        }

        // For sessions: compute which existing session ids will be deleted
        // by approval (current scope - payload ids). Admin sees this in
        // the diff panel before clicking Approve.
        $willDeleteIds = [];
        if ($row->entity_type === 'sessions') {
            $payloadIds = array_values(array_filter(array_column($payload, 'id'), fn ($v) => $v > 0));
            $currentIds = FactoryLocator::get('Table')->get('MovieSessions')
                ->find()
                ->where(['cinema_source_id' => (int)$row->cinema_source_id])
                ->select(['id'])
                ->disableHydration()
                ->all()
                ->extract('id')
                ->toList();
            $currentIds = array_map('intval', $currentIds);
            $willDeleteIds = array_values(array_diff($currentIds, $payloadIds));
        }

        return $this->response->withType('application/json')->withStringBody(json_encode([
            'id'             => $row->id,
            'entity_type'    => $row->entity_type,
            'status'         => $row->status,
            'summary'        => $row->summary,
            'admin_note'     => $row->admin_note,
            'will_delete_ids'=> $willDeleteIds,
            'created'        => $row->created instanceof \DateTimeInterface ? $row->created->format('Y-m-d H:i') : (string)$row->created,
            'cinema'         => $row->cinema_source ? [
                'id' => $row->cinema_source->id, 'cinema_name' => $row->cinema_source->cinema_name,
            ] : null,
            'submitter'      => $row->user ? [
                'id' => $row->user->id, 'name' => $row->user->name, 'email' => $row->user->email,
            ] : null,
            'proposed'       => $payload,
            'current'        => $current,
        ], JSON_UNESCAPED_SLASHES));
    }

    /**
     * POST /admin/change-requests/approve  body: { id }
     * Apply the payload inside a transaction. Sessions are upserted (id>0 = update,
     * id=null = insert). If any row throws, the transaction rolls back and the
     * request stays pending so the admin can re-try.
     */
    public function changeRequestsApprove(): \Cake\Http\Response
    {
        $auth = $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $id = (int)$this->request->getData('id');
        if ($id <= 0) return $this->jsonResponse(400, ['error' => 'id required']);

        $tbl = FactoryLocator::get('Table')->get('B2bChangeRequests');
        $cr  = $tbl->find()->where(['id' => $id, 'status' => 'pending'])->first();
        if (!$cr) return $this->jsonResponse(404, ['error' => 'Pending change-request not found']);

        $payload = json_decode((string)$cr->payload, true) ?: [];
        if (!$payload) return $this->jsonResponse(400, ['error' => 'Empty payload']);

        $applied = 0; $errors = [];
        $conn = $tbl->getConnection();

        try {
            $conn->begin();

            if ($cr->entity_type === 'sessions') {
                $ms = FactoryLocator::get('Table')->get('MovieSessions');

                // Source-of-truth: payload is the full desired state for
                // this operator's sessions. Anything currently in the db
                // for this cinema_source_id that isn't in the payload
                // gets deleted on approval.
                $cinemaId    = (int)$cr->cinema_source_id;
                $payloadIds  = array_values(array_filter(array_map(
                    fn ($r) => (int)($r['id'] ?? 0),
                    $payload
                ), fn ($v) => $v > 0));
                $currentIds  = $ms->find()
                    ->where(['cinema_source_id' => $cinemaId])
                    ->select(['id'])
                    ->disableHydration()
                    ->all()
                    ->extract('id')
                    ->toList();
                $currentIds = array_map('intval', $currentIds);
                $deleteIds  = array_values(array_diff($currentIds, $payloadIds));

                foreach ($payload as $i => $rec) {
                    // Force the cinema_source_id to the change-request's
                    // cinema; never trust the spreadsheet to declare which
                    // cinema it's editing.
                    $rec['cinema_source_id'] = (int)$cr->cinema_source_id;

                    if (!empty($rec['id'])) {
                        $entity = $ms->find()
                            ->where(['id' => (int)$rec['id'], 'cinema_source_id' => (int)$cr->cinema_source_id])
                            ->first();
                        if (!$entity) {
                            $errors[] = "Row $i: session #{$rec['id']} not found for this cinema, skipped";
                            continue;
                        }
                        $ms->patchEntity($entity, $rec, ['accessibleFields' => [
                            'movie_id' => true, 'caption_type' => true, 'session_date' => true,
                            'session_time_display' => true, 'session_start' => true,
                            'booking_url' => true, 'is_accessible' => true,
                        ]]);
                        $ms->saveOrFail($entity);
                    } else {
                        // Derive session_day (varchar 10, NOT NULL) + iso_date_t
                        // from session_date so inserts satisfy the schema.
                        if (!empty($rec['session_date'])) {
                            $dt = new \DateTime((string)$rec['session_date']);
                            if (empty($rec['session_day']))  $rec['session_day']  = $dt->format('D');     // 'Tue'
                            if (empty($rec['iso_date_t']))   $rec['iso_date_t']   = $dt->format(\DateTime::ATOM);
                        }
                        $entity = $ms->newEntity($rec, ['accessibleFields' => [
                            'movie_id' => true, 'cinema_source_id' => true, 'caption_type' => true,
                            'session_date' => true, 'session_time_display' => true,
                            'session_start' => true, 'session_day' => true, 'iso_date_t' => true,
                            'booking_url' => true, 'is_accessible' => true, 'chain' => true,
                        ]]);
                        // chain defaults to the cinema's chain on insert.
                        if (empty($entity->chain)) {
                            $cs = FactoryLocator::get('Table')->get('CinemaSources')
                                ->find()->where(['id' => (int)$cr->cinema_source_id])->first();
                            if ($cs) $entity->chain = $cs->chain;
                        }
                        $ms->saveOrFail($entity);
                    }
                    $applied++;
                }
                if ($deleteIds) {
                    $deleted = $ms->deleteAll(['id IN' => $deleteIds]);
                    $applied += $deleted;
                }
            } elseif ($cr->entity_type === 'cinemas') {
                $cs = FactoryLocator::get('Table')->get('CinemaSources');
                foreach ($payload as $i => $rec) {
                    // Operators can only ever submit edits to their own
                    // cinema; the validator enforces that. Belt-and-braces
                    // here too.
                    if ((int)($rec['id'] ?? 0) !== (int)$cr->cinema_source_id) {
                        $errors[] = "Row $i: refusing to edit cinema {$rec['id']} from this operator's queue";
                        continue;
                    }
                    $entity = $cs->find()->where(['id' => (int)$rec['id']])->first();
                    if (!$entity) {
                        $errors[] = "Row $i: cinema #{$rec['id']} not found";
                        continue;
                    }
                    $cs->patchEntity($entity, $rec, ['accessibleFields' => [
                        'chain' => true, 'state_code' => true, 'cinema_name' => true,
                        'address' => true, 'cinema_url' => true, 'is_active' => true,
                    ]]);
                    $cs->saveOrFail($entity);
                    $applied++;
                }
            } else {
                $errors[] = 'Entity type "' . $cr->entity_type . '" not yet supported for auto-apply';
            }

            $cr->set('status',      'approved', ['guard' => false]);
            $cr->set('reviewed_by', (int)$auth['id'],    ['guard' => false]);
            $cr->set('reviewed_at', new \DateTime(),     ['guard' => false]);
            $tbl->saveOrFail($cr);

            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            return $this->jsonResponse(500, ['error' => 'Could not apply: ' . $e->getMessage()]);
        }

        // Best-effort notify - failures don't roll back the approval.
        try {
            $u = FactoryLocator::get('Table')->get('Users')->find()->where(['id' => $cr->user_id])->first();
            if ($u && $u->email) {
                $body = "Hi " . $u->name . ","
                      . "\n\nYour data change request has been approved and applied. $applied row(s) updated."
                      . "\n\nYou can see your live data at https://staging.hearandsee.com.au/b2b/data-management/."
                      . "\n\nHear and See";
                (new \Cake\Mailer\Mailer('default'))
                    ->setTo($u->email, $u->name)
                    ->setSubject('Your data change request was approved')
                    ->deliver($body);
            }
        } catch (\Throwable $e) { /* swallow */ }

        return $this->jsonResponse(200, ['ok' => true, 'applied' => $applied, 'errors' => $errors]);
    }

    /**
     * POST /admin/change-requests/reject  body: { id, reason? }
     */
    public function changeRequestsReject(): \Cake\Http\Response
    {
        $auth = $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $id = (int)$this->request->getData('id');
        $reason = trim((string)$this->request->getData('reason', ''));
        if ($id <= 0) return $this->jsonResponse(400, ['error' => 'id required']);

        $tbl = FactoryLocator::get('Table')->get('B2bChangeRequests');
        $cr  = $tbl->find()->where(['id' => $id, 'status' => 'pending'])->first();
        if (!$cr) return $this->jsonResponse(404, ['error' => 'Pending change-request not found']);

        $cr->set('status',      'rejected', ['guard' => false]);
        $cr->set('admin_note',  $reason !== '' ? $reason : null, ['guard' => false]);
        $cr->set('reviewed_by', (int)$auth['id'],   ['guard' => false]);
        $cr->set('reviewed_at', new \DateTime(),    ['guard' => false]);
        $tbl->saveOrFail($cr);

        try {
            $u = FactoryLocator::get('Table')->get('Users')->find()->where(['id' => $cr->user_id])->first();
            if ($u && $u->email) {
                $body = "Hi " . $u->name . ","
                      . "\n\nYour data change request was not applied."
                      . ($reason !== '' ? "\n\nAdmin note: " . $reason : '')
                      . "\n\nYou can re-submit a corrected file from the B2B portal."
                      . "\n\nHear and See";
                (new \Cake\Mailer\Mailer('default'))
                    ->setTo($u->email, $u->name)
                    ->setSubject('Your data change request needs another look')
                    ->deliver($body);
            }
        } catch (\Throwable $e) { /* swallow */ }

        return $this->jsonResponse(200, ['ok' => true]);
    }


    /**
     * POST /admin/cinemas-table/import (multipart)
     * Mirrors sessionsTableImport: parse, validate via CinemasImportValidator,
     * apply in a transaction.
     */
    public function cinemasTableImport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $file = $this->request->getUploadedFile('file');
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->jsonResponse(400, ['error' => 'No file uploaded']);
        }

        $tmp = $file->getStream()->getMetadata('uri');
        $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
        try {
            $reader = $ext === 'csv'
                ? new \PhpOffice\PhpSpreadsheet\Reader\Csv()
                : new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            // setReadDataOnly skips style + formula parsing - much lighter
            // on memory for the 20k+ row session sheets.
            $reader->setReadDataOnly(true);
            $rowsRead = $reader->load($tmp)->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            return $this->jsonResponse(400, ['error' => 'Could not parse file: ' . $e->getMessage()]);
        }

        // Lenient: bad rows surface in `errors`, good rows ship. See the
        // sessions importer for the rationale + delete-scope notes.
        $validator = new \App\Service\CinemasImportValidator(null, strict: false);
        $result    = $validator->validate($rowsRead);
        if (!$result['ok'] && empty($result['rows'])) {
            return $this->jsonResponse(400, [
                'error'  => empty($result['errors'])
                    ? 'Validation failed. Fix the file and resubmit.'
                    : 'Every row in the file failed validation. See errors for details.',
                'errors' => $result['errors'],
            ]);
        }

        // Full-replace scope (client requirement). Cinemas missing from
        // the sheet are deleted, with cascade to their movie_sessions
        // and favourite-cinema references. The client signed off on
        // this destructive behaviour - they want to be able to remove
        // closed venues by trimming the sheet rather than clicking
        // through the row UI. seen_ids protects in-sheet rows that
        // failed validation so they're not accidentally nuked while
        // the admin is still fixing the file.
        $tbl = FactoryLocator::get('Table')->get('CinemaSources');
        $seenIds = array_map('intval', $result['seen_ids'] ?? []);

        $currentIds = $tbl->find()
            ->select(['id'])
            ->disableHydration()
            ->all()
            ->extract('id')
            ->toList();
        $currentIds = array_map('intval', $currentIds);
        $deleteIds  = array_values(array_diff($currentIds, $seenIds));

        $wouldInsert = count(array_filter($result['rows'], fn ($r) => (int)($r['id'] ?? 0) === 0));
        $wouldUpdate = count(array_filter($result['rows'], fn ($r) => (int)($r['id'] ?? 0) > 0));
        $wouldDelete = count($deleteIds);
        $wouldSkip   = count($result['errors']);

        if (!$this->request->getData('apply')) {
            return $this->jsonResponse(200, [
                'dry_run'      => true,
                'would_insert' => $wouldInsert,
                'would_update' => $wouldUpdate,
                'would_delete' => $wouldDelete,
                'would_skip'   => $wouldSkip,
                'errors'       => $result['errors'],
            ]);
        }

        $created = 0; $updated = 0; $deleted = 0; $errors = [];
        $conn = $tbl->getConnection();

        try {
            $conn->begin();
            foreach ($result['rows'] as $i => $rec) {
                $id = (int)($rec['id'] ?? 0);
                if ($id > 0) {
                    $entity = $tbl->find()->where(['id' => $id])->first();
                    if (!$entity) {
                        $errors[] = "Row " . ($i + 2) . ": id $id not found, skipped";
                        continue;
                    }
                    $tbl->patchEntity($entity, $rec, ['accessibleFields' => [
                        'chain' => true, 'state_code' => true, 'cinema_name' => true,
                        'address' => true, 'cinema_url' => true, 'is_active' => true,
                    ]]);
                    $tbl->saveOrFail($entity);
                    $updated++;
                } else {
                    $entity = $tbl->newEntity($rec, ['accessibleFields' => [
                        'chain' => true, 'state_code' => true, 'cinema_name' => true,
                        'address' => true, 'cinema_url' => true, 'is_active' => true,
                        'cinema' => true, 'source_mode' => true,
                    ]]);
                    $tbl->saveOrFail($entity);
                    $created++;
                }
            }
            if ($deleteIds) {
                // Cascade: a cinema's sessions and favourite-cinema rows
                // can't outlive the cinema itself. App-level rather than
                // FK cascade so the cleanup works on existing data
                // without a schema change.
                FactoryLocator::get('Table')->get('MovieSessions')
                    ->deleteAll(['cinema_source_id IN' => $deleteIds]);
                FactoryLocator::get('Table')->get('UserFavouriteCinemas')
                    ->deleteAll(['cinema_source_id IN' => $deleteIds]);
                $deleted = $tbl->deleteAll(['id IN' => $deleteIds]);
            }
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            return $this->jsonResponse(500, ['error' => 'Apply failed: ' . $e->getMessage()]);
        }

        return $this->jsonResponse(200, [
            'created' => $created,
            'updated' => $updated,
            'deleted' => $deleted,
            'skipped' => $result['errors'],
            'errors'  => $errors,
        ]);
    }

    /**
     * POST /admin/movies-table/import (multipart)
     */
    public function moviesTableImport(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        $file = $this->request->getUploadedFile('file');
        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            return $this->jsonResponse(400, ['error' => 'No file uploaded']);
        }

        $tmp = $file->getStream()->getMetadata('uri');
        $ext = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
        try {
            $reader = $ext === 'csv'
                ? new \PhpOffice\PhpSpreadsheet\Reader\Csv()
                : new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            // setReadDataOnly skips style + formula parsing - much lighter
            // on memory for the 20k+ row session sheets.
            $reader->setReadDataOnly(true);
            $rowsRead = $reader->load($tmp)->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            return $this->jsonResponse(400, ['error' => 'Could not parse file: ' . $e->getMessage()]);
        }

        // Lenient: bad rows surface in `errors`, good rows ship.
        $validator = new \App\Service\MoviesImportValidator(strict: false);
        $result    = $validator->validate($rowsRead);
        if (!$result['ok'] && empty($result['rows'])) {
            return $this->jsonResponse(400, [
                'error'  => empty($result['errors'])
                    ? 'Validation failed. Fix the file and resubmit.'
                    : 'Every row in the file failed validation. See errors for details.',
                'errors' => $result['errors'],
            ]);
        }

        // Full-replace scope: the xlsx is canonical for the whole movies
        // table. Movies in the DB whose id isn't in the upload (valid OR
        // invalid) get deleted, with cascade to their sessions and
        // saved-movie references. seen_ids protects in-sheet rows that
        // just failed validation from accidental nuke.
        $tbl = FactoryLocator::get('Table')->get('Movies');
        $seenIds = array_map('intval', $result['seen_ids'] ?? []);

        $currentIds = $tbl->find()
            ->select(['id'])
            ->disableHydration()
            ->all()
            ->extract('id')
            ->toList();
        $currentIds = array_map('intval', $currentIds);
        $deleteIds  = array_values(array_diff($currentIds, $seenIds));

        $wouldInsert = count(array_filter($result['rows'], fn ($r) => (int)($r['id'] ?? 0) === 0));
        $wouldUpdate = count(array_filter($result['rows'], fn ($r) => (int)($r['id'] ?? 0) > 0));
        $wouldDelete = count($deleteIds);
        $wouldSkip   = count($result['errors']);

        if (!$this->request->getData('apply')) {
            return $this->jsonResponse(200, [
                'dry_run'      => true,
                'would_insert' => $wouldInsert,
                'would_update' => $wouldUpdate,
                'would_delete' => $wouldDelete,
                'would_skip'   => $wouldSkip,
                'errors'       => $result['errors'],
            ]);
        }

        $created = 0; $updated = 0; $deleted = 0; $errors = [];
        $conn = $tbl->getConnection();

        try {
            $conn->begin();
            foreach ($result['rows'] as $i => $rec) {
                $id = (int)($rec['id'] ?? 0);
                if ($id > 0) {
                    $entity = $tbl->find()->where(['id' => $id])->first();
                    if (!$entity) {
                        $errors[] = "Row " . ($i + 2) . ": id $id not found, skipped";
                        continue;
                    }
                    $tbl->patchEntity($entity, $rec, ['accessibleFields' => [
                        'title' => true, 'slug' => true, 'poster_url' => true,
                        'release_date' => true, 'release_year' => true, 'source_chain' => true,
                    ]]);
                    $tbl->saveOrFail($entity);
                    $updated++;
                } else {
                    $entity = $tbl->newEntity($rec, ['accessibleFields' => [
                        'title' => true, 'slug' => true, 'poster_url' => true,
                        'release_date' => true, 'release_year' => true, 'source_chain' => true,
                    ]]);
                    $tbl->saveOrFail($entity);
                    $created++;
                }
            }
            if ($deleteIds) {
                FactoryLocator::get('Table')->get('MovieSessions')
                    ->deleteAll(['movie_id IN' => $deleteIds]);
                FactoryLocator::get('Table')->get('UserSavedMovies')
                    ->deleteAll(['movie_id IN' => $deleteIds]);
                $deleted = $tbl->deleteAll(['id IN' => $deleteIds]);
            }
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            return $this->jsonResponse(500, ['error' => 'Apply failed: ' . $e->getMessage()]);
        }

        return $this->jsonResponse(200, [
            'created' => $created,
            'updated' => $updated,
            'deleted' => $deleted,
            'skipped' => $result['errors'],
            'errors'  => $errors,
        ]);
    }


    /* ───────────────── Settings (admin overview + maintenance) ─────────────
       Read-only platform status + a handful of one-click ops actions. The
       maintenance triggers wrap the existing bin/cake commands and spawn
       them in the background so the request returns immediately. */

    public function settings(): void
    {
        $this->requireAdmin();

        $ms    = FactoryLocator::get('Table')->get('MovieSessions');
        $mov   = FactoryLocator::get('Table')->get('Movies');
        $cs    = FactoryLocator::get('Table')->get('CinemaSources');
        $users = FactoryLocator::get('Table')->get('Users');
        $cr    = FactoryLocator::get('Table')->get('B2bChangeRequests');

        $stats = [
            'sessions'             => $ms->find()->count(),
            'movies'               => $mov->find()->count(),
            'cinemas'              => $cs->find()->count(),
            'cinemas_active'       => $cs->find()->where(['is_active' => true])->count(),
            'users_total'          => $users->find()->count(),
            'users_admin'          => $users->find()->where(['role' => 'admin'])->count(),
            'users_cinema'         => $users->find()->where(['role' => 'cinema'])->count(),
            'users_customer'       => $users->find()->where(['role' => 'user'])->count(),
            'applications_pending' => $users->find()->where(['role' => 'cinema', 'status' => 'pending'])->count(),
            'cr_pending'           => $cr->find()->where(['status' => 'pending'])->count(),
            'cr_approved'          => $cr->find()->where(['status' => 'approved'])->count(),
            'cr_rejected'          => $cr->find()->where(['status' => 'rejected'])->count(),
        ];

        // Latest scrape signal per chain. Sessions live cycle so the most
        // recent `modified` is a fair proxy for "last scrape ran for this
        // chain". Not perfect (manual imports also bump modified) but
        // good enough for an at-a-glance dashboard.
        $perChain = [];
        $chainRows = $ms->find()
            ->select(['chain', 'last' => $ms->find()->func()->max('modified')])
            ->groupBy('chain')
            ->disableHydration()
            ->all();
        foreach ($chainRows as $r) {
            $last = $r['last'];
            $perChain[] = [
                'chain' => (string)$r['chain'],
                'last'  => $last instanceof \DateTimeInterface ? $last->format('D j M, H:i') : (string)$last,
            ];
        }

        // Tail logs/error.log, drop DebugKit chatter.
        $logPath  = WWW_ROOT . '../logs/error.log';
        $logLines = [];
        if (is_readable($logPath)) {
            $raw = @file($logPath, FILE_IGNORE_NEW_LINES);
            if ($raw !== false) {
                $filtered = array_filter($raw, fn($l) => !str_contains($l, 'DebugKit is disabling'));
                $logLines = array_slice($filtered, -30);
            }
        }

        // SMTP + email summary (read from config + user_email_logs).
        $smtpHost = (string)\Cake\Core\Configure::read('EmailTransport.default.host', '');
        $smtpFrom = (string)\Cake\Core\Configure::read('Email.default.from', '');
        $emailLogsTable = FactoryLocator::get('Table')->get('UserEmailLogs');
        $emailsSent = $emailLogsTable->find()->where(['status' => 'sent'])->count();
        $lastEmail  = $emailLogsTable->find()->orderByDesc('sent_at')->select(['sent_at', 'email_type', 'recipient_email'])->disableHydration()->first();

        $this->set(compact('stats', 'perChain', 'logLines', 'smtpHost', 'smtpFrom', 'emailsSent', 'lastEmail'));
    }

    /**
     * Helper: spawn a Cake command in the background and return without
     * waiting. The web request returns immediately; the command writes
     * to logs/{name}.log. Apache user (www-data) needs +x on bin/cake
     * and read on the project tree.
     */
    private function spawnCommand(string $command, string $logName): bool
    {
        $cmd = sprintf(
            'cd %s && nohup bin/cake %s >> logs/%s.log 2>&1 & disown',
            escapeshellarg(ROOT),
            escapeshellcmd($command),
            escapeshellcmd($logName)
        );
        @shell_exec($cmd);
        // shell_exec returns null in background scenarios, so trust the spawn.
        return true;
    }

    public function settingsCacheClear(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $this->spawnCommand('cache clear_all', 'cache_clear');
        $this->Flash->success('Cache clear kicked off. Schema cache refreshes within a few seconds.');
        return $this->redirect('/admin/settings');
    }

    public function settingsRunScrapers(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        foreach (['event', 'hoyts', 'palace', 'village', 'movingstory'] as $chain) {
            $this->spawnCommand('scrape_' . $chain . '_sessions', 'scrape');
        }
        $this->Flash->success('5 scrapers kicked off in the background. Refresh in ~5-10 minutes to see fresh sessions.');
        return $this->redirect('/admin/settings');
    }

    public function settingsSendDigest(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $this->spawnCommand('send_weekly_digest_emails', 'alerts');
        $this->Flash->success('Weekly digest send kicked off. Subscribed customers receive within a minute.');
        return $this->redirect('/admin/settings');
    }

    /* ───────────────── Manual broadcast (Sharon's one-off blast) ──────────
       /admin/digest renders a compose form; /admin/digest/send fans it out
       to everyone with alert_weekly_digest = 1. The same HMAC unsubscribe
       link rides on the email so the legal requirement holds.

       Fingerprint idempotency: the same subject+body within a 5-minute
       window is treated as a duplicate-click and rejected. Kept in session
       rather than a DB table to avoid a migration; the consequence is the
       guard only spans a single admin's session, which is the realistic
       scenario for a double-click anyway. */

    public function digestCompose(): void
    {
        $this->requireAdmin();

        $usersTable = FactoryLocator::get('Table')->get('Users');
        $prefsTable = FactoryLocator::get('Table')->get('UserPreferences');

        // Recipient count = users with active=1 AND alert_weekly_digest=1.
        $recipientCount = $usersTable->find()
            ->innerJoinWith('UserPreferences', function ($q) {
                return $q->where(['UserPreferences.alert_weekly_digest' => true]);
            })
            ->where(['Users.status' => 'active'])
            ->count();

        $this->set('recipientCount', $recipientCount);
        $this->set('subject', (string)$this->request->getQuery('subject'));
        $this->set('body', (string)$this->request->getQuery('body'));
        $this->viewBuilder()->setTemplate('digest');
    }

    public function digestSend(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);

        $subject = trim((string)$this->request->getData('subject'));
        $body    = trim((string)$this->request->getData('body'));
        $preview = (bool)$this->request->getData('preview');

        if ($subject === '' || $body === '') {
            $this->Flash->error('Subject and body are both required.');
            return $this->redirect('/admin/digest');
        }

        // Preview: send just to the logged-in admin. Same code path,
        // single-recipient filter.
        if ($preview) {
            $session  = $this->request->getSession();
            $authUser = (array)$session->read('Auth.user');
            $usersTable = FactoryLocator::get('Table')->get('Users');
            $me = $usersTable->find()->where(['id' => (int)($authUser['id'] ?? 0)])->first();
            if (!$me) {
                $this->Flash->error('Could not resolve your account for preview.');
                return $this->redirect('/admin/digest');
            }
            try {
                $mailer = new \App\Mailer\UserNotificationMailer();
                $mailer->manualBroadcast($me, $subject, $body);
                $mailer->deliver();
                $this->Flash->success('Preview sent to ' . (string)$me->email . '.');
            } catch (\Throwable $e) {
                \Cake\Log\Log::error('Broadcast preview failed: ' . $e->getMessage());
                $this->Flash->error('Preview failed: ' . $e->getMessage());
            }
            return $this->redirect('/admin/digest');
        }

        // Fingerprint = subject + body. Block a second send of the same
        // content within 5 minutes of the previous successful one.
        $fingerprint = hash('sha256', $subject . "\n----\n" . $body);
        $session     = $this->request->getSession();
        $lastBroadcast = (array)$session->read('Admin.lastBroadcast');
        if (
            isset($lastBroadcast['fingerprint'], $lastBroadcast['at'])
            && $lastBroadcast['fingerprint'] === $fingerprint
            && (time() - (int)$lastBroadcast['at']) < 300
        ) {
            $this->Flash->error('That same message was just sent. Wait 5 minutes before re-sending, or change the subject.');
            return $this->redirect('/admin/digest');
        }

        $usersTable = FactoryLocator::get('Table')->get('Users');
        $recipients = $usersTable->find()
            ->innerJoinWith('UserPreferences', function ($q) {
                return $q->where(['UserPreferences.alert_weekly_digest' => true]);
            })
            ->where(['Users.status' => 'active'])
            ->all();

        $sent = 0; $failed = 0;
        foreach ($recipients as $recipient) {
            try {
                $mailer = new \App\Mailer\UserNotificationMailer();
                $mailer->manualBroadcast($recipient, $subject, $body);
                $mailer->deliver();
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                \Cake\Log\Log::warning('Broadcast to ' . (string)($recipient->email ?? '?') . ' failed: ' . $e->getMessage());
            }
        }

        $session->write('Admin.lastBroadcast', [
            'fingerprint' => $fingerprint,
            'at'          => time(),
        ]);

        $this->Flash->success(sprintf(
            'Broadcast sent. %d delivered, %d failed.',
            $sent,
            $failed
        ));
        return $this->redirect('/admin/digest');
    }

    public function settingsSendAlerts(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $this->spawnCommand('send_new_session_alert_emails', 'alerts');
        $this->Flash->success('New-release alert pass kicked off.');
        return $this->redirect('/admin/settings');
    }

    public function settingsTestEmail(): \Cake\Http\Response
    {
        $this->requireAdmin();
        $this->request->allowMethod(['post']);
        $to = trim((string)$this->request->getData('to'));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->Flash->error('Provide a valid email address.');
            return $this->redirect('/admin/settings');
        }
        try {
            (new \Cake\Mailer\Mailer('default'))
                ->setTo($to)
                ->setSubject('Hear and See - test email')
                ->deliver("This is a test email from the Hear and See admin settings panel.\n\nSent at " . date('Y-m-d H:i:s') . ".\n\nIf you got this, SMTP is working.");
            $this->Flash->success('Test email sent to ' . h($to) . '. Check inbox (and spam).');
        } catch (\Throwable $e) {
            $this->Flash->error('Email failed: ' . $e->getMessage());
        }
        return $this->redirect('/admin/settings');
    }

}
