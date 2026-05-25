<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Datasource\FactoryLocator;

/**
 * Validates rows from a session-import upload (B2B or admin). Returns
 * row-level errors so the caller can show the operator exactly what to
 * fix. On success, returns cleaned rows ready to upsert (derived fields
 * like session_day / iso_date_t already filled in).
 *
 * Two modes:
 *
 *   Strict (default, B2B path): a single bad row causes the whole upload
 *   to be rejected. Mixed-state imports are hard to reason about for an
 *   operator editing their own venue's sessions; the operator fixes the
 *   spreadsheet and resubmits.
 *
 *   Lenient (admin path): valid rows still come back in `rows`; bad rows
 *   surface in `errors`. The caller applies the good and shows the bad
 *   so a 2000-row import isn't aborted by one malformed cell. `seen_ids`
 *   carries every id that appeared in the file (valid or not) so the
 *   full-replace delete-scope calculation doesn't accidentally nuke a
 *   DB row that was in the spreadsheet but failed validation.
 */
class SessionsImportValidator
{
    /**
     * Caption-type whitelist. Case-insensitive match; the validator
     * canonicalises to one of these. Add new values here as the
     * catalogue grows (see distinct caption_type values in db).
     */
    public const CAPTION_TYPES = [
        'Closed Captions',
        'Open Captions',
        'English Subtitles',
        'Audio Description',
        'Sensory Screening',
    ];

    /**
     * Optional cinema-source-id pin. When non-null (B2B path) every row
     * is forced to this cinema, and any spreadsheet value that disagrees
     * is reported as a row-level error.
     */
    private ?int $pinnedCinemaId;

    /** Whether the whole upload aborts on any row failure (strict) or
     *  valid rows still ship through with errors reported (lenient). */
    private bool $strict;

    /** @var array<int,bool> Cached lookup of valid movie_id values. */
    private array $movieIdCache = [];

    /** @var array<int,bool> Cached lookup of valid cinema_source_id values. */
    private array $cinemaIdCache = [];

    public function __construct(?int $pinnedCinemaId = null, bool $strict = true)
    {
        $this->pinnedCinemaId = $pinnedCinemaId;
        $this->strict         = $strict;
    }

    /**
     * Validate a parsed sheet (header row at index 0, data from index 1).
     *
     * @return array{
     *   ok:        bool,
     *   rows:      array<int,array<string,mixed>>,  cleaned rows the caller can persist
     *   errors:    array<int,array{row:int,field:string,message:string}>,
     *   seen_ids:  array<int,int>  every id present in the sheet (valid or not)
     * }
     */
    public function validate(array $sheet): array
    {
        if (count($sheet) < 2) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_file', 'message' => 'File has no data rows'],
            ], 'seen_ids' => []];
        }

        $header = array_map(static fn ($h) => trim((string)$h), $sheet[0]);
        $idx    = array_flip($header);

        // id is required so the upsert path can match rows back to existing
        // db records. Without it every row reads as id=0 -> "new insert"
        // and the full-replace delete-scope wipes every existing row.
        // That was a real near-miss: a 30k-row sheet without an id column
        // silently full-rewrites movie_sessions, which is almost never
        // what the operator means by "I removed a column to test the
        // rejection path".
        $required = ['id', 'caption_type', 'session_date', 'session_time_display'];
        $missing = [];
        foreach ($required as $col) {
            if (!isset($idx[$col])) $missing[] = $col;
        }
        if ($missing) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_header', 'message' => 'Missing required columns: ' . implode(', ', $missing)],
            ], 'seen_ids' => []];
        }

        $cleaned  = [];
        $errors   = [];
        $seenIds  = [];

        // Sheet row N -> spreadsheet display row (1-based, header is row 1).
        for ($i = 1; $i < count($sheet); $i++) {
            $displayRow = $i + 1;
            $row = $sheet[$i];
            // Skip completely empty rows (xlsx pads trailing blanks).
            if (!array_filter($row, static fn ($v) => $v !== null && $v !== '')) continue;

            $rowErrors = [];
            $rec       = $this->extractRow($row, $idx, $displayRow, $rowErrors);

            // Track every id we saw before any validation outcome, so the
            // caller can preserve in-sheet rows from the full-replace
            // delete-scope even if validation rejected them.
            if (($rec['id'] ?? 0) > 0) {
                $seenIds[(int)$rec['id']] = (int)$rec['id'];
            }

            // Cross-field checks once the per-field ones have run.
            $this->validateRow($rec, $displayRow, $rowErrors);

            if ($rowErrors) {
                array_push($errors, ...$rowErrors);
            } else {
                $cleaned[] = $rec;
            }
        }

        $seenIds = array_values($seenIds);

        // Strict mode: any per-row error tanks the whole batch. Lenient
        // mode (admin): valid rows ship, errors surface for the operator
        // to fix and re-upload at their own pace.
        if ($this->strict && $errors) {
            return ['ok' => false, 'rows' => [], 'errors' => $errors, 'seen_ids' => $seenIds];
        }

        if (!$cleaned && !$errors) {
            return ['ok' => false, 'rows' => [], 'errors' => [
                ['row' => 1, 'field' => '_file', 'message' => 'No valid data rows in file'],
            ], 'seen_ids' => $seenIds];
        }

        // Lenient: ok = "anything to apply". Strict-with-no-errors falls
        // through here too with errors === [].
        return [
            'ok'       => $cleaned !== [],
            'rows'     => $cleaned,
            'errors'   => $errors,
            'seen_ids' => $seenIds,
        ];
    }

    /**
     * Pull each known field out of the raw sheet row + coerce types.
     * Per-cell parse errors are captured here; cross-row logic in
     * validateRow().
     */
    private function extractRow(array $row, array $idx, int $displayRow, array &$errors): array
    {
        $rec = [
            'id'                   => $this->pickInt($row, $idx, 'id', 0),
            'movie_id'             => $this->pickInt($row, $idx, 'movie_id', 0),
            'cinema_source_id'     => $this->pickInt($row, $idx, 'cinema_source_id', 0),
            'caption_type'         => trim((string)($row[$idx['caption_type']] ?? '')),
            'session_date'         => $this->parseDate($row[$idx['session_date']] ?? null),
            // Excel auto-coerces "7:30 PM" cells into time-typed values
            // which serialize as a fraction of a day (0.8125 = 19:30).
            // parseTimeDisplay normalises that back to "g:i A" so the
            // imported row matches what the exporter writes out.
            'session_time_display' => $this->parseTimeDisplay($row[$idx['session_time_display']] ?? null),
            'session_start'        => isset($idx['session_start'])
                                        ? $this->parseDateTime($row[$idx['session_start']] ?? null)
                                        : null,
            'booking_url'          => isset($idx['booking_url'])
                                        ? trim((string)($row[$idx['booking_url']] ?? ''))
                                        : '',
            'is_accessible'        => isset($idx['is_accessible'])
                                        ? (int)!empty($row[$idx['is_accessible']])
                                        : 1,
        ];

        // Date parse failure surfaces as field error so the row block
        // gets a clean reason.
        if (!empty($row[$idx['session_date']] ?? null) && $rec['session_date'] === null) {
            $errors[] = ['row' => $displayRow, 'field' => 'session_date', 'message' => 'Could not parse session_date'];
        }
        if (isset($idx['session_start']) && !empty($row[$idx['session_start']] ?? null) && $rec['session_start'] === null) {
            $errors[] = ['row' => $displayRow, 'field' => 'session_start', 'message' => 'Could not parse session_start'];
        }

        return $rec;
    }

    /**
     * Cross-field + range + reference checks. Mutates $rec to add derived
     * fields (session_day, iso_date_t, canonical caption_type) on success.
     */
    private function validateRow(array &$rec, int $displayRow, array &$errors): void
    {
        $id  = (int)$rec['id'];
        $mid = (int)$rec['movie_id'];

        // Caption type whitelist (case-insensitive).
        $caption = $this->canonicalCaption($rec['caption_type']);
        if ($caption === null) {
            $errors[] = [
                'row' => $displayRow, 'field' => 'caption_type',
                'message' => 'Must be one of: ' . implode(', ', self::CAPTION_TYPES),
            ];
        } else {
            $rec['caption_type'] = $caption;
        }

        // session_date presence + sensible range.
        if ($rec['session_date'] === null) {
            $errors[] = ['row' => $displayRow, 'field' => 'session_date', 'message' => 'session_date is required'];
        } else {
            $today = new \DateTimeImmutable('today');
            $when  = new \DateTimeImmutable($rec['session_date']);
            $past  = $today->modify('-2 years');
            $fut   = $today->modify('+18 months');
            if ($when < $past) {
                $errors[] = ['row' => $displayRow, 'field' => 'session_date', 'message' => 'session_date is more than 2 years in the past'];
            }
            if ($when > $fut) {
                $errors[] = ['row' => $displayRow, 'field' => 'session_date', 'message' => 'session_date is more than 18 months in the future'];
            }
            // Derive session_day (varchar 10 NOT NULL on the table).
            $rec['session_day'] = $when->format('D');
        }

        // session_time_display: required, but if blank and we have a
        // session_start datetime, derive from there rather than rejecting
        // the row. Excel imports that lose the display string still
        // round-trip cleanly that way.
        if ($rec['session_time_display'] === '' && $rec['session_start'] !== null) {
            try {
                $rec['session_time_display'] = (new \DateTimeImmutable($rec['session_start']))->format('g:i A');
            } catch (\Throwable) { /* leave blank, error below */ }
        }
        if ($rec['session_time_display'] === '') {
            $errors[] = ['row' => $displayRow, 'field' => 'session_time_display', 'message' => 'session_time_display is required'];
        } elseif (mb_strlen($rec['session_time_display']) > 20) {
            $errors[] = ['row' => $displayRow, 'field' => 'session_time_display', 'message' => 'Too long (max 20 characters)'];
        }

        // session_start optional but if present must match session_date.
        if ($rec['session_start'] !== null && $rec['session_date'] !== null) {
            if (substr($rec['session_start'], 0, 10) !== $rec['session_date']) {
                $errors[] = ['row' => $displayRow, 'field' => 'session_start', 'message' => 'session_start date does not match session_date'];
            }
            // Derive iso_date_t.
            $rec['iso_date_t'] = (new \DateTimeImmutable($rec['session_start']))->format(\DateTimeImmutable::ATOM);
        }

        // booking_url, when provided, must be http(s) and not absurdly long.
        if ($rec['booking_url'] !== '') {
            if (mb_strlen($rec['booking_url']) > 500) {
                $errors[] = ['row' => $displayRow, 'field' => 'booking_url', 'message' => 'Too long (max 500 characters)'];
            } elseif (!filter_var($rec['booking_url'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $rec['booking_url'])) {
                $errors[] = ['row' => $displayRow, 'field' => 'booking_url', 'message' => 'Must be a valid http(s) URL'];
            }
        }

        // Cinema-source-id rules.
        if ($this->pinnedCinemaId !== null) {
            // B2B path: spreadsheet's cinema_source_id (if set) must match
            // the operator's own; we'll overwrite to be safe but flag a
            // mismatch so the operator notices.
            if ($rec['cinema_source_id'] > 0 && $rec['cinema_source_id'] !== $this->pinnedCinemaId) {
                $errors[] = ['row' => $displayRow, 'field' => 'cinema_source_id',
                    'message' => 'You can only edit sessions for your own cinema (id ' . $this->pinnedCinemaId . ')'];
            }
            $rec['cinema_source_id'] = $this->pinnedCinemaId;
        } else {
            // Admin path: required to be a real cinema_sources.id.
            if ($rec['cinema_source_id'] <= 0) {
                $errors[] = ['row' => $displayRow, 'field' => 'cinema_source_id', 'message' => 'cinema_source_id is required'];
            } elseif (!$this->cinemaExists($rec['cinema_source_id'])) {
                $errors[] = ['row' => $displayRow, 'field' => 'cinema_source_id', 'message' => 'cinema_source_id not found in cinema_sources'];
            }
        }

        // movie_id is required on insert; on update it can be left blank
        // (the existing row keeps its movie_id).
        if ($id <= 0) {
            if ($mid <= 0) {
                $errors[] = ['row' => $displayRow, 'field' => 'movie_id', 'message' => 'New rows must include a movie_id'];
            } elseif (!$this->movieExists($mid)) {
                $errors[] = ['row' => $displayRow, 'field' => 'movie_id', 'message' => "movie_id $mid not found in movies"];
            }
        } else {
            // Update: validate movie_id only if the operator explicitly set one.
            if ($mid > 0 && !$this->movieExists($mid)) {
                $errors[] = ['row' => $displayRow, 'field' => 'movie_id', 'message' => "movie_id $mid not found in movies"];
            }
        }
    }

    private function canonicalCaption(string $raw): ?string
    {
        $needle = mb_strtolower(trim($raw));
        if ($needle === '') return null;
        foreach (self::CAPTION_TYPES as $canon) {
            if (mb_strtolower($canon) === $needle) return $canon;
        }
        // Common shorthand the catalogue used in older imports + the new
        // AD/SS additions from the scraper overhaul.
        $aliases = [
            'cc'                 => 'Closed Captions',
            'oc'                 => 'Open Captions',
            'subtitles'          => 'English Subtitles',
            'english'            => 'English Subtitles',
            'ad'                 => 'Audio Description',
            'audio description'  => 'Audio Description',
            'ss'                 => 'Sensory Screening',
            'sensory'            => 'Sensory Screening',
            'sensory friendly'   => 'Sensory Screening',
            'sensory-friendly'   => 'Sensory Screening',
        ];
        return $aliases[$needle] ?? null;
    }

    private function movieExists(int $id): bool
    {
        if ($id <= 0) return false;
        if (isset($this->movieIdCache[$id])) return $this->movieIdCache[$id];
        $hit = FactoryLocator::get('Table')->get('Movies')->find()
            ->where(['id' => $id])->select(['id'])->disableHydration()->first();
        return $this->movieIdCache[$id] = ($hit !== null);
    }

    private function cinemaExists(int $id): bool
    {
        if ($id <= 0) return false;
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

    /**
     * Coerce whatever Excel handed us into a human-readable time string
     * like "7:30 PM". The input might be:
     *   - already a sensible string ("7:30 PM", "19:30", "1930")    => trim and return
     *   - a fraction-of-day float (0.8125 = 19:30)                  => format from Excel time
     *   - a DateTime / PhpSpreadsheet date cell                     => format()
     *   - blank                                                     => empty string (caller derives from session_start)
     */
    private function parseTimeDisplay($v): string
    {
        if ($v === null || $v === '') return '';
        if ($v instanceof \DateTimeInterface) return $v->format('g:i A');
        // Numeric values are Excel's serialisation of time-typed cells —
        // 0.5 = noon, 0.8125 = 19:30. Anything <= 1.0 is a same-day time
        // fraction (Excel sometimes also stores full datetime as
        // days-since-epoch, which is well above 1).
        if (is_numeric($v)) {
            $f = (float)$v;
            if ($f >= 0 && $f < 1) {
                $totalSeconds = (int)round($f * 86400);
                $h = intdiv($totalSeconds, 3600);
                $m = intdiv($totalSeconds % 3600, 60);
                try {
                    return (new \DateTimeImmutable(sprintf('@%d', $h * 3600 + $m * 60)))
                        ->setTimezone(new \DateTimeZone('UTC'))->format('g:i A');
                } catch (\Throwable) { return ''; }
            }
            // Larger numerics are likely Excel serial datetimes — let
            // the shared helper handle them.
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($f)->format('g:i A');
            } catch (\Throwable) { return ''; }
        }
        return trim((string)$v);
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

    private function parseDateTime($v): ?string
    {
        if ($v === null || $v === '') return null;
        if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d H:i:s');
        if (is_numeric($v)) {
            try { return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$v)->format('Y-m-d H:i:s'); }
            catch (\Throwable $e) { /* fall through */ }
        }
        $s = trim((string)$v);
        $ts = strtotime($s);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }
}
