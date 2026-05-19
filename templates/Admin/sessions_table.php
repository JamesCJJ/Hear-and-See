<?php
/**
 * @var \App\View\AppView $this
 *
 * Read-only Tabulator view + xlsx round-trip. Embedded into the WP
 * admin shell at /admin-dashboard/ninja-tables/.
 */
$this->assign('title', 'Sessions Table');
?>

<link href="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/css/tabulator.min.css" rel="stylesheet">
<style>
    .ca-table-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding: 12px 16px;
        background: #fafaf7;
        border: 1px solid #e0ddd6;
        border-radius: 6px;
        margin: 0 0 12px;
    }
    .ca-table-toolbar h2 { font-size: 15px; margin: 0; flex: 1; }
    .ca-table-toolbar .ca-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 4px;
        border: 1px solid #ccc;
        cursor: pointer;
    }
    .ca-table-toolbar .ca-btn--primary { background: #f5c400; border-color: #f5c400; color: #1a1a1a; }
    .ca-table-toolbar .ca-btn--secondary { background: #fff; color: #1a1a1a; }
    .ca-table-toolbar .ca-btn:disabled { opacity: 0.6; cursor: wait; }
    #ca-table-status {
        font-size: 13px;
        color: #666;
        margin: 8px 16px 0;
        min-height: 1.4em;
    }
    #ca-table-status.is-error { color: #A32D2D; }
    #ca-table-status.is-ok    { color: #1D9E75; }
    #sessions-table { margin: 0 16px 16px; }
</style>

<div class="ca-table-toolbar">
    <h2>Sessions table (read-only view)</h2>
    <button type="button" class="ca-btn ca-btn--primary" id="ca-export-btn">⬇ Export to Excel</button>
    <button type="button" class="ca-btn ca-btn--secondary" id="ca-import-btn">⬆ Import from Excel/CSV</button>
    <input type="file" id="ca-import-file" accept=".xlsx,.csv" style="display:none">
</div>
<p id="ca-table-status">Loading…</p>
<div id="sessions-table"></div>

<div id="ca-loading-overlay" class="ca-loading-overlay" role="status" aria-live="polite">
    <div class="ca-loading-overlay__card">
        <div class="ca-loading-overlay__spinner" aria-hidden="true"></div>
        <div>
            <div class="ca-loading-overlay__text" id="ca-loading-text">Working…</div>
            <div class="ca-loading-overlay__hint" id="ca-loading-hint">This can take a while for big files - please keep the tab open.</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
<script>
(function () {
    var statusEl  = document.getElementById('ca-table-status');
    var overlay   = document.getElementById('ca-loading-overlay');
    var overlayT  = document.getElementById('ca-loading-text');
    var overlayH  = document.getElementById('ca-loading-hint');
    function setStatus(msg, kind) {
        statusEl.textContent = msg || '';
        statusEl.className = kind ? ('is-' + kind) : '';
    }
    // Loading overlay: shown for any import phase + the export download
    // so the admin can see the page is working through a long-running
    // xlsx/csv round-trip (20k-row sheets take 30-60s on the HDD box).
    // Both buttons are disabled while the overlay's up so a stray
    // double-click can't fire two parallel imports.
    function startLoading(text, hint) {
        overlayT.textContent = text || 'Working…';
        overlayH.textContent = hint || 'This can take a while for big files - please keep the tab open.';
        overlay.classList.add('is-on');
        document.getElementById('ca-import-btn').disabled = true;
        document.getElementById('ca-export-btn').disabled = true;
    }
    function stopLoading() {
        overlay.classList.remove('is-on');
        document.getElementById('ca-import-btn').disabled = false;
        document.getElementById('ca-export-btn').disabled = false;
    }

    var table = new Tabulator('#sessions-table', {
        ajaxURL: '<?= $this->Url->build('/admin/sessions-table.json') ?>',
        layout: 'fitDataStretch',
        height: '70vh',
        pagination: true,
        paginationSize: 50,
        paginationSizeSelector: [25, 50, 100, 200],
        movableColumns: true,
        responsiveLayout: false,
        columns: [
            { title: 'id',                   field: 'id',                   width: 70,  sorter: 'number', frozen: true },
            { title: 'Movie',                field: 'movie_title',          width: 220, headerFilter: 'input' },
            { title: 'Cinema',               field: 'cinema_name',          width: 200, headerFilter: 'input' },
            { title: 'Chain',                field: 'chain',                width: 110, headerFilter: 'list', headerFilterParams: { values: true } },
            { title: 'Caption type',         field: 'caption_type',         width: 130, headerFilter: 'list', headerFilterParams: { values: true } },
            { title: 'Date',                 field: 'session_date',         width: 110, sorter: 'date', headerFilter: 'input' },
            { title: 'Time',                 field: 'session_time_display', width: 90 },
            { title: 'Starts',               field: 'session_start',        width: 140 },
            { title: 'Booking URL',          field: 'booking_url',          width: 220, formatter: 'link', formatterParams: { target: '_blank' } },
            { title: 'Accessible',           field: 'is_accessible',        width: 100, hozAlign: 'center', formatter: 'tickCross', sorter: 'number' },
            { title: 'movie_id',             field: 'movie_id',             width: 80,  sorter: 'number' },
            { title: 'cinema_source_id',     field: 'cinema_source_id',     width: 80,  sorter: 'number' },
        ],
    });

    table.on('dataLoaded', function (data) {
        setStatus('Loaded ' + data.length + ' rows.', 'ok');
    });
    table.on('ajaxError', function () {
        setStatus('Failed to load data.', 'error');
    });

    // Import flow.
    var btn = document.getElementById('ca-import-btn');
    var input = document.getElementById('ca-import-file');
    btn.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () {
        var file = input.files[0];
        if (!file) return;
        if (!confirm('Import "' + file.name + '"? Rows will be matched by id and the editable columns updated.')) {
            input.value = '';
            return;
        }
        setStatus('Importing ' + file.name + '…');
        startLoading('Reading ' + file.name + '…', 'Validating rows - no changes yet.');

        var fd = new FormData();
        fd.append('file', file);
        // Two-phase upload. First POST is a dry-run that returns
            // would_insert / would_update / would_delete counts. Show a
            // confirm dialog so the admin sees exactly what the import
            // will do (especially deletes - source-of-truth means rows
            // missing from the spreadsheet get removed from the db).
            // Second POST sets apply=1 to actually run it.
            function doRequest(applyFlag) {
                var fd2 = new FormData();
                fd2.append('file', file);
                if (applyFlag) fd2.append('apply', '1');
                return fetch('<?= $this->Url->build('/admin/sessions-table/import') ?>', {
                    method: 'POST', body: fd2, credentials: 'include',
                }).then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); });
            }
            doRequest(false).then(function (r) {
                if (!r.ok) {
                    var msg = r.body.error || 'Import failed.';
                    if (r.body.errors && r.body.errors.length) {
                        msg += ' First few: ' + r.body.errors.slice(0, 3)
                            .map(function (e) { return 'row ' + e.row + ' / ' + e.field + ': ' + e.message; })
                            .join('  |  ');
                        if (r.body.errors.length > 3) msg += ' \u2026+' + (r.body.errors.length - 3) + ' more';
                    }
                    setStatus(msg, 'error');
                    return null;
                }
                var b = r.body;
                // Stop the spinner before the blocking confirm so the
                // admin can read the numbers and decide. Re-armed for
                // the apply phase below.
                stopLoading();
                var lines = [
                    'About to apply changes to movie_sessions:',
                    '',
                    '  Insert ' + b.would_insert + ' new row(s)',
                    '  Update ' + b.would_update + ' existing row(s)',
                    '  Delete ' + b.would_delete + ' row(s) missing from the spreadsheet',
                ];
                if (b.would_skip > 0) {
                    lines.push('  Skip ' + b.would_skip + ' row(s) with validation errors:');
                    var SHOW = 8;
                    (b.errors || []).slice(0, SHOW).forEach(function (e) {
                        lines.push('      row ' + e.row + ' / ' + e.field + ': ' + e.message);
                    });
                    if ((b.errors || []).length > SHOW) {
                        lines.push('      ... and ' + ((b.errors.length) - SHOW) + ' more');
                    }
                }
                lines.push('');
                if (b.would_delete > 0) {
                    lines.push('DELETIONS ARE PERMANENT. Make sure the spreadsheet is the complete source of truth for the rows in scope.');
                    lines.push('');
                }
                lines.push('Continue?');
                var ok = confirm(lines.join('\n'));
                if (!ok) { setStatus('Cancelled. No changes applied.', null); return null; }
                setStatus('Applying\u2026');
                startLoading('Applying ' + (b.would_insert + b.would_update + b.would_delete) + ' changes\u2026',
                             'Writing to the database - do not close this tab.');
                return doRequest(true);
            }).then(function (r) {
                if (!r) return;
                if (!r.ok) { setStatus((r.body.error || 'Apply failed.'), 'error'); return; }
                var parts = [];
                if (typeof r.body.created !== 'undefined') parts.push('Created ' + r.body.created);
                if (typeof r.body.updated !== 'undefined') parts.push('Updated ' + r.body.updated);
                if (typeof r.body.deleted !== 'undefined') parts.push('Deleted ' + r.body.deleted);
                setStatus(parts.join(', ') + '.', 'ok');
                if (typeof table !== 'undefined') table.replaceData();
            }).catch(function (e) {
                setStatus('Network error: ' + e.message, 'error');
            }).finally(function () {
                stopLoading();
                input.value = '';
            });
    });

    // Export flow - fetch as a blob so we can show the spinner during
    // the wait. With an <a target=_blank> the browser just opens a blank
    // tab while the server takes 10s+ on a 20k-row sheet and the admin
    // has no idea anything's happening.
    document.getElementById('ca-export-btn').addEventListener('click', function () {
        startLoading('Building Excel export…', 'Streaming rows out of the database - keep the tab open.');
        setStatus('Exporting…');
        fetch('<?= $this->Url->build('/admin/sessions-table/export') ?>', { credentials: 'include' })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                var cd   = r.headers.get('Content-Disposition') || '';
                var m    = cd.match(/filename="?([^";]+)"?/);
                var name = m ? m[1] : 'sessions-export.xlsx';
                return r.blob().then(function (blob) { return { blob: blob, name: name }; });
            })
            .then(function (out) {
                triggerDownload(out.blob, out.name);
                setStatus('Exported ' + out.name + '.', 'ok');
            })
            .catch(function (e) {
                setStatus('Export failed: ' + e.message, 'error');
            })
            .finally(stopLoading);
    });

    // Cross-origin iframe download bridge. Chrome blocks anchor.click()
    // downloads from inside cross-origin iframes regardless of the
    // allow="downloads" attribute, so when we're embedded (the WP admin
    // shell is the normal case) we hand the blob to the top frame via
    // postMessage and let it do the click in its own document context.
    // Direct-access path (no parent) still uses the anchor trick.
    function triggerDownload(blob, name) {
        if (window.parent && window.parent !== window) {
            try {
                window.parent.postMessage(
                    { type: 'hs:download-blob', blob: blob, name: name },
                    '*'
                );
                return;
            } catch (e) { /* fall through to direct */ }
        }
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url; a.download = name;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }
}());
</script>
