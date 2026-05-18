<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Datasource\FactoryLocator;

/**
 * Validates rows from a cinemas import (admin or B2B). Mirrors
 * SessionsImportValidator's shape so callers can swap them.
 *
 * Strict by default - any row error aborts the whole upload.
 * The cinema row schema is simpler than sessions: just six editable
 * fields (chain, state_code, cinema_name, address, cinema_url,
 * is_active). New rows also need `cinema` (a slug-style internal key).
 */
class CinemasImportValidator
{
    public const STATE_CODES = ['ACT','NSW','NT','QLD','SA','TAS','VIC','WA'];

    /**
     * @param int|null $pinnedCinemaId  When set (B2B path), only this row
     *                                  may be edited and new rows are not
     *                                  permitted.
     */
    private ?int $pinnedCinemaId;
    private bool $strict;

    /** @var array<int,bool> */
    private array $cinemaIdCache = [];

    public function __construct(?int $pinnedCinemaId = null, bool $strict = true)
    {
        $this->pinnedCinemaId = $pinnedCinemaId;
        $this->strict         = $strict;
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

        $required = ['chain', 'cinema_name'];
        $missing  = [];
        foreach ($required as $col) {
            if (!isset($idx[$col])) $missing[] = $col;
        }
        if ($missing) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_header', 'message' => 'Missing required columns: ' . implode(', ', $missing)],
            ], 'seen_ids' => []];
        }

        $cleaned = []; $errors = []; $seenIds = [];

        for ($i = 1; $i < count($sheet); $i++) {
            $displayRow = $i + 1;
            $row = $sheet[$i];
            if (!array_filter($row, static fn ($v) => $v !== null && $v !== '')) continue;

            $rowErrors = [];
            $rec = $this->extractRow($row, $idx, $displayRow, $rowErrors);
            if (($rec['id'] ?? 0) > 0) {
                $seenIds[(int)$rec['id']] = (int)$rec['id'];
            }
            $this->validateRow($rec, $displayRow, $rowErrors);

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

    private function extractRow(array $row, array $idx, int $displayRow, array &$errors): array
    {
        $rec = [
            'id'           => $this->pickInt($row, $idx, 'id', 0),
            'chain'        => trim((string)($row[$idx['chain']] ?? '')),
            'state_code'   => isset($idx['state_code']) ? strtoupper(trim((string)($row[$idx['state_code']] ?? ''))) : '',
            'cinema_name'  => trim((string)($row[$idx['cinema_name']] ?? '')),
            'address'      => isset($idx['address'])    ? trim((string)($row[$idx['address']]    ?? '')) : '',
            'cinema_url'   => isset($idx['cinema_url']) ? trim((string)($row[$idx['cinema_url']] ?? '')) : '',
            'is_active'    => isset($idx['is_active'])  ? (int)!empty($row[$idx['is_active']])           : 1,
        ];
        return $rec;
    }

    private function validateRow(array &$rec, int $displayRow, array &$errors): void
    {
        $id = (int)$rec['id'];

        // B2B pin: only the operator's own row is editable, and inserts
        // aren't allowed (admin handles new cinemas via the application
        // approval flow).
        if ($this->pinnedCinemaId !== null) {
            if ($id <= 0) {
                $errors[] = ['row' => $displayRow, 'field' => 'id',
                    'message' => 'New cinemas must be added by an admin (request via the cinema-applications flow). Leave the id column as-is to edit your existing row.'];
            } elseif ($id !== $this->pinnedCinemaId) {
                $errors[] = ['row' => $displayRow, 'field' => 'id',
                    'message' => 'You can only edit your own cinema (id ' . $this->pinnedCinemaId . ')'];
            }
        }

        if ($rec['chain'] === '') {
            $errors[] = ['row' => $displayRow, 'field' => 'chain', 'message' => 'chain is required'];
        } elseif (mb_strlen($rec['chain']) > 50) {
            $errors[] = ['row' => $displayRow, 'field' => 'chain', 'message' => 'chain max 50 characters'];
        }

        if ($rec['cinema_name'] === '') {
            $errors[] = ['row' => $displayRow, 'field' => 'cinema_name', 'message' => 'cinema_name is required'];
        } elseif (mb_strlen($rec['cinema_name']) > 255) {
            $errors[] = ['row' => $displayRow, 'field' => 'cinema_name', 'message' => 'cinema_name max 255 characters'];
        }

        if ($rec['state_code'] !== '' && !in_array($rec['state_code'], self::STATE_CODES, true)) {
            $errors[] = ['row' => $displayRow, 'field' => 'state_code',
                'message' => 'Must be one of: ' . implode(', ', self::STATE_CODES)];
        }

        if ($rec['address'] !== '' && mb_strlen($rec['address']) > 255) {
            $errors[] = ['row' => $displayRow, 'field' => 'address', 'message' => 'address max 255 characters'];
        }

        if ($rec['cinema_url'] !== '') {
            if (mb_strlen($rec['cinema_url']) > 500) {
                $errors[] = ['row' => $displayRow, 'field' => 'cinema_url', 'message' => 'cinema_url max 500 characters'];
            } elseif (!filter_var($rec['cinema_url'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $rec['cinema_url'])) {
                $errors[] = ['row' => $displayRow, 'field' => 'cinema_url', 'message' => 'Must be a valid http(s) URL'];
            }
        }

        // Admin path validates id-on-update + auto-fills `cinema` slug
        // on insert (it's a NOT NULL column we don't expose in the sheet).
        if ($this->pinnedCinemaId === null && $id > 0 && !$this->cinemaExists($id)) {
            $errors[] = ['row' => $displayRow, 'field' => 'id', 'message' => "cinema id $id not found"];
        }
        if ($id <= 0) {
            // Derive a slug-y "cinema" key from cinema_name + state_code so
            // the NOT NULL schema column is satisfied. Doesn't need to be
            // unique - it's a free-text label used in older scraper paths.
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $rec['cinema_name']));
            $slug = trim($slug, '-');
            if ($rec['state_code']) $slug .= '-' . strtolower($rec['state_code']);
            $rec['cinema'] = $slug ?: 'cinema-' . substr(md5((string)microtime(true)), 0, 6);
            // source_mode: admin imports default to 'manual' (no scraper).
            $rec['source_mode'] = 'manual';
        }
    }

    private function cinemaExists(int $id): bool
    {
        if (isset($this->cinemaIdCache[$id])) return $this->cinemaIdCache[$id];
        $hit = FactoryLocator::get('Table')->get('CinemaSources')->find()
            ->where(['id' => $id])->select(['id'])->disableHydration()->first();
        return $this->cinemaIdCache[$id] = ($hit !== null);
    }

    private function pickInt(array $row, array $idx, string $key, int $default): int
    {
        if (!isset($idx[$key])) return $default;
        $v = $row[$idx[$key]] ?? null;
        return ($v === '' || $v === null) ? $default : (int)$v;
    }
}
