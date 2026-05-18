<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Datasource\FactoryLocator;

/**
 * Movies import validator. Admin-only - operators never edit movies.
 * Most rows come from scrapers; this path lets an admin manually fix
 * titles, posters, release years etc.
 *
 * Fields the admin can set (everything else is scraper-managed):
 *   id, title, slug, poster_url, release_date, release_year, source_chain
 */
class MoviesImportValidator
{
    private bool $strict;

    /** @var array<int,bool> */
    private array $movieIdCache = [];

    public function __construct(bool $strict = true)
    {
        $this->strict = $strict;
    }

    public function validate(array $sheet): array
    {
        if (count($sheet) < 2) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_file', 'message' => 'File has no data rows'],
            ], 'seen_ids' => []];
        }

        $header = array_map(static fn ($h) => trim((string)$h), $sheet[0]);
        $idx    = array_flip($header);

        if (!isset($idx['title'])) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_header', 'message' => 'Missing required column: title'],
            ], 'seen_ids' => []];
        }

        $cleaned = []; $errors = []; $seenIds = [];

        for ($i = 1; $i < count($sheet); $i++) {
            $displayRow = $i + 1;
            $row = $sheet[$i];
            if (!array_filter($row, static fn ($v) => $v !== null && $v !== '')) continue;

            $rowErrors = [];
            $rec = [
                'id'           => $this->pickInt($row, $idx, 'id', 0),
                'title'        => trim((string)($row[$idx['title']] ?? '')),
                'slug'         => isset($idx['slug'])         ? trim((string)($row[$idx['slug']] ?? '')) : '',
                'poster_url'   => isset($idx['poster_url'])   ? trim((string)($row[$idx['poster_url']] ?? '')) : '',
                'source_chain' => isset($idx['source_chain']) ? trim((string)($row[$idx['source_chain']] ?? '')) : '',
                'release_year' => $this->pickInt($row, $idx, 'release_year', 0),
                'release_date' => isset($idx['release_date']) ? $this->parseDate($row[$idx['release_date']] ?? null) : null,
            ];

            $id = (int)$rec['id'];
            if ($id > 0) {
                $seenIds[$id] = $id;
            }

            if ($rec['title'] === '') {
                $rowErrors[] = ['row' => $displayRow, 'field' => 'title', 'message' => 'title is required'];
            } elseif (mb_strlen($rec['title']) > 255) {
                $rowErrors[] = ['row' => $displayRow, 'field' => 'title', 'message' => 'title max 255 characters'];
            }

            if ($rec['poster_url'] !== '' && !filter_var($rec['poster_url'], FILTER_VALIDATE_URL)) {
                $rowErrors[] = ['row' => $displayRow, 'field' => 'poster_url', 'message' => 'Must be a valid URL'];
            }

            if ($rec['release_year'] > 0 && ($rec['release_year'] < 1900 || $rec['release_year'] > 2100)) {
                $rowErrors[] = ['row' => $displayRow, 'field' => 'release_year', 'message' => 'release_year out of range'];
            }

            if ($id > 0 && !$this->movieExists($id)) {
                $rowErrors[] = ['row' => $displayRow, 'field' => 'id', 'message' => "movie id $id not found"];
            }

            // Derive slug on insert when not supplied. slug is NOT NULL
            // on the schema.
            if ($id <= 0 && $rec['slug'] === '' && $rec['title'] !== '') {
                $s = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $rec['title']));
                $rec['slug'] = trim($s, '-');
            }

            if ($rowErrors) array_push($errors, ...$rowErrors);
            else $cleaned[] = $rec;
        }

        $seenIds = array_values($seenIds);

        if ($this->strict && $errors) {
            return ['ok' => false, 'rows' => [], 'errors' => $errors, 'seen_ids' => $seenIds];
        }
        if (!$cleaned && !$errors) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_file', 'message' => 'No valid data rows in file'],
            ], 'seen_ids' => $seenIds];
        }
        return [
            'ok'       => $cleaned !== [],
            'rows'     => $cleaned,
            'errors'   => $errors,
            'seen_ids' => $seenIds,
        ];
    }

    private function movieExists(int $id): bool
    {
        if (isset($this->movieIdCache[$id])) return $this->movieIdCache[$id];
        $hit = FactoryLocator::get('Table')->get('Movies')->find()
            ->where(['id' => $id])->select(['id'])->disableHydration()->first();
        return $this->movieIdCache[$id] = ($hit !== null);
    }

    private function pickInt(array $row, array $idx, string $key, int $default): int
    {
        if (!isset($idx[$key])) return $default;
        $v = $row[$idx[$key]] ?? null;
        return ($v === '' || $v === null) ? $default : (int)$v;
    }

    private function parseDate($v): ?string
    {
        if ($v === null || $v === '') return null;
        if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d');
        if (is_numeric($v)) {
            try { return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$v)->format('Y-m-d'); }
            catch (\Throwable $e) { /* fall through */ }
        }
        $s = trim((string)$v);
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $s)) return substr($s, 0, 10);
        $ts = strtotime($s);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}
