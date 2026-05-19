<?php
/** @var \App\View\AppView $this */
$this->assign('title', ucfirst(str_replace('_', ' ', 'cinemas_table')));
?>
<link href="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/css/tabulator.min.css" rel="stylesheet">
<style>
    .ca-table-toolbar { display:flex; align-items:center; gap:12px; padding:12px 16px; background:#fafaf7; border:1px solid #e0ddd6; border-radius:6px; margin:0 0 12px; }
    .ca-table-toolbar h2 { font-size:15px; margin:0; flex:1; }
    #ca-status { font-size:13px; color:#666; margin:8px 16px 0; min-height:1.4em; }
    #ca-status.is-error { color:#A32D2D; }
    #ca-status.is-ok { color:#1D9E75; }
    #ca-grid { margin:0 16px 16px; }
</style>
<style>
    .ca-table-toolbar .ca-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; font-size:13px; font-weight:600; border-radius:4px; border:1px solid #ccc; cursor:pointer; text-decoration:none; }
    .ca-table-toolbar .ca-btn--primary { background:#f5c400; border-color:#f5c400; color:#1a1a1a; }
    .ca-table-toolbar .ca-btn--secondary { background:#fff; color:#1a1a1a; }
    .ca-table-toolbar .ca-btn[disabled],
    .ca-table-toolbar .ca-btn--disabled { opacity:0.55; cursor:not-allowed; }
</style>
<div class="ca-table-toolbar">
    <h2 data-table-title>Loading…</h2>
    <button type="button" class="ca-btn ca-btn--primary" id="ca-export-btn">⬇ Export to Excel</button>
    <button type="button" class="ca-btn ca-btn--secondary" id="ca-import-btn">⬆ Import from Excel/CSV</button>
    <input type="file" id="ca-import-file" accept=".xlsx,.csv" style="display:none">
</div>
<p id="ca-status">Loading…</p>
<div id="ca-grid"></div>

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
<script id="ca-table-config">
window.HS_TABLE_CONFIG = '__cinemas_table__';
</script>
<script>
(function () {
    var status   = document.getElementById('ca-status');
    var overlay  = document.getElementById('ca-loading-overlay');
    var overlayT = document.getElementById('ca-loading-text');
    var overlayH = document.getElementById('ca-loading-hint');
    function set(msg, kind) { status.textContent = msg; status.className = kind ? 'is-'+kind : ''; }
    var setStatus = set;
    function startLoading(text, hint) {
        overlayT.textContent = text || 'Working…';
        overlayH.textContent = hint || 'This can take a while for big files - please keep the tab open.';
        overlay.classList.add('is-on');
        var ib = document.getElementById('ca-import-btn'); if (ib) ib.disabled = true;
        var eb = document.getElementById('ca-export-btn'); if (eb) eb.disabled = true;
    }
    function stopLoading() {
        overlay.classList.remove('is-on');
        var ib = document.getElementById('ca-import-btn'); if (ib) ib.disabled = false;
        var eb = document.getElementById('ca-export-btn'); if (eb) eb.disabled = false;
    }
    var configs = {
        'movies_table': {
            title: 'Movies',
            url:   '<?= $this->Url->build('/admin/movies-table.json') ?>',
            cols:  [
                { title:'id', field:'id', width:70, sorter:'number', frozen:true },
                { title:'Chain', field:'source_chain', width:110, headerFilter:'list', headerFilterParams:{values:true} },
                { title:'Title', field:'title', width:280, headerFilter:'input' },
                { title:'Slug', field:'slug', width:240, headerFilter:'input' },
                { title:'Year', field:'release_year', width:80, sorter:'number' },
                { title:'Release date', field:'release_date', width:120, sorter:'date' },
                { title:'Has poster', field:'has_poster', width:100, hozAlign:'center', formatter:'tickCross', sorter:'number' },
            ],
        },
        'cinemas_table': {
            title: 'Cinema sources',
            url:   '<?= $this->Url->build('/admin/cinemas-table.json') ?>',
            cols:  [
                { title:'id', field:'id', width:70, sorter:'number', frozen:true },
                { title:'Chain', field:'chain', width:110, headerFilter:'list', headerFilterParams:{values:true} },
                { title:'State', field:'state_code', width:80, headerFilter:'list', headerFilterParams:{values:true} },
                { title:'Cinema name', field:'cinema_name', width:240, headerFilter:'input' },
                { title:'Address', field:'address', width:300, headerFilter:'input' },
                { title:'Active', field:'is_active', width:90, hozAlign:'center', formatter:'tickCross', sorter:'number' },
                { title:'URL', field:'cinema_url', width:240, formatter:'link', formatterParams:{target:'_blank'} },
            ],
        },
        'members_table': {
            title: 'Members',
            url:   '<?= $this->Url->build('/admin/members-table.json') ?>',
            cols:  [
                { title:'id', field:'id', width:70, sorter:'number', frozen:true },
                { title:'Name', field:'name', width:200, headerFilter:'input' },
                { title:'Email', field:'email', width:240, headerFilter:'input' },
                { title:'Role', field:'role', width:120, headerFilter:'list', headerFilterParams:{values:true} },
                { title:'Joined', field:'created', width:120, sorter:'date' },
            ],
        },
    };
    var key = (window.HS_TABLE_CONFIG || '').replace(/^__|__$/g, '');
    var cfg = configs[key];
    if (!cfg) { set('Misconfigured', 'error'); return; }
    document.querySelector('[data-table-title]').textContent = cfg.title;

    var table = new Tabulator('#ca-grid', {
        ajaxURL: cfg.url,
        layout: 'fitDataStretch',
        height: '70vh',
        pagination: true,
        paginationSize: 50,
        paginationSizeSelector: [25, 50, 100, 200],
        movableColumns: true,
        columns: cfg.cols,
    });
    table.on('dataLoaded', function (d) { set('Loaded ' + d.length + ' rows.', 'ok'); });
    table.on('ajaxError', function () { set('Failed to load.', 'error'); });


    // Import flow. POST as multipart, show row-level errors from the
    // validator if they come back.
    var importBtn = document.getElementById('ca-import-btn');
    var importInput = document.getElementById('ca-import-file');
    if (importBtn && importInput) {
        importBtn.addEventListener('click', function () { importInput.click(); });
        importInput.addEventListener('change', function () {
            var file = importInput.files[0];
            if (!file) return;
            if (!confirm('Import "' + file.name + '"? Rows match by id; new rows insert.')) {
                importInput.value = '';
                return;
            }
            set('Importing ' + file.name + '…');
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
                return fetch('<?= $this->Url->build('/admin/cinemas-table/import') ?>', {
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
                stopLoading();
                var lines = [
                    'About to apply changes to cinema_sources:',
                    '',
                    '  Insert ' + b.would_insert + ' new cinema(s)',
                    '  Update ' + b.would_update + ' existing cinema(s)',
                    '  Delete ' + b.would_delete + ' cinema(s) missing from the spreadsheet',
                ];
                if (b.would_skip > 0) {
                    lines.push('  Skip ' + b.would_skip + ' row(s) with validation errors:');
                    var SHOW = 8;
                    var errs = (b.errors || []).slice(0, SHOW);
                    errs.forEach(function (e) {
                        lines.push('      row ' + e.row + ' / ' + e.field + ': ' + e.message);
                    });
                    if ((b.errors || []).length > SHOW) {
                        lines.push('      ... and ' + ((b.errors.length) - SHOW) + ' more (see status bar after this dialog)');
                    }
                }
                lines.push('');
                if (b.would_delete > 0) {
                    lines.push('DELETIONS ARE PERMANENT and will also remove every');
                    lines.push('session and saved-favourite tied to each deleted cinema.');
                    lines.push('Make sure the spreadsheet is the complete list you want kept.');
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
                importInput.value = '';
            });
        });
    }

    // Export flow - fetch as blob so the spinner is visible during
    // the wait.
    var exportBtn = document.getElementById('ca-export-btn');
    if (exportBtn) {
        exportBtn.addEventListener('click', function () {
            startLoading('Building Excel export…', 'Streaming rows out of the database - keep the tab open.');
            setStatus('Exporting…');
            fetch('<?= $this->Url->build('/admin/cinemas-table/export') ?>', { credentials: 'include' })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    var cd   = r.headers.get('Content-Disposition') || '';
                    var m    = cd.match(/filename="?([^";]+)"?/);
                    var name = m ? m[1] : 'cinemas-export.xlsx';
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
    }

    // See sessions_table.php - Chrome blocks anchor.click() downloads in
    // cross-origin iframes; delegate to the parent when there is one.
    function triggerDownload(blob, name) {
        if (window.parent && window.parent !== window) {
            try {
                window.parent.postMessage(
                    { type: 'hs:download-blob', blob: blob, name: name },
                    '*'
                );
                return;
            } catch (e) { /* fall through */ }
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
