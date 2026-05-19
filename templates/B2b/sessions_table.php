<?php
/** @var \App\View\AppView $this */
$this->assign('title', 'Your sessions');
?>
<link href="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/css/tabulator.min.css" rel="stylesheet">
<style>
    .ca-table-toolbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:12px 16px; background:#fafaf7; border:1px solid #e0ddd6; border-radius:6px; margin:0 0 12px; }
    .ca-table-toolbar h2 { font-size:15px; margin:0; flex:1; }
    .ca-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; font-size:13px; font-weight:600; border-radius:4px; border:1px solid #ccc; cursor:pointer; text-decoration:none; }
    .ca-btn--primary   { background:#f5c400; border-color:#f5c400; color:#1a1a1a; }
    .ca-btn--secondary { background:#fff; color:#1a1a1a; }
    .ca-btn[disabled]  { opacity:0.55; cursor:not-allowed; }
    #ca-status { font-size:13px; margin:8px 16px 0; min-height:1.4em; color:#666; }
    #ca-status.is-error { color:#A32D2D; }
    #ca-status.is-ok    { color:#1D9E75; }
    #ca-grid { margin:0 16px 16px; }
</style>
<div class="ca-table-toolbar">
    <h2>Your sessions</h2>
    <a href="<?= $this->Url->build('/api/b2b/sessions.xlsx') ?>" class="ca-btn ca-btn--primary">⬇ Export to Excel</a>
    <button type="button" class="ca-btn ca-btn--secondary" id="ca-import-btn">⬆ Import from Excel/CSV</button>
    <input type="file" id="ca-import-file" accept=".xlsx,.csv" style="display:none">
</div>
<p id="ca-status">Loading…</p>
<div id="ca-grid"></div>

<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
<script>
(function () {
    var status = document.getElementById('ca-status');
    function set(msg, kind) { status.textContent = msg; status.className = kind ? 'is-' + kind : ''; }

    var table = new Tabulator('#ca-grid', {
        ajaxURL: '<?= $this->Url->build('/api/b2b/sessions') ?>',
        ajaxResponse: function (_url, _params, response) { return response && response.rows ? response.rows : []; },
        layout: 'fitDataStretch',
        height: '70vh',
        pagination: true,
        paginationSize: 50,
        paginationSizeSelector: [25, 50, 100, 200],
        movableColumns: true,
        placeholder: 'No sessions yet - use the Import button to add some.',
        initialSort: [{ column: 'session_start', dir: 'asc' }],
        columns: [
            { title: 'id',           field: 'id',                   width: 70,  sorter: 'number', frozen: true },
            { title: 'Movie',        field: 'movie_title',          width: 240, headerFilter: 'input' },
            { title: 'Caption',      field: 'caption_type',         width: 130, headerFilter: 'list', headerFilterParams: { values: true } },
            { title: 'Date',         field: 'session_date',         width: 110, sorter: 'date',   headerFilter: 'input' },
            { title: 'Time',         field: 'session_time_display', width: 90 },
            { title: 'Start',        field: 'session_start',        width: 150, sorter: 'date' },
            { title: 'Booking URL',  field: 'booking_url',          width: 240, formatter: 'link', formatterParams: { target: '_blank' } },
            { title: 'Accessible',   field: 'is_accessible',        width: 110, hozAlign: 'center', formatter: 'tickCross', sorter: 'number' },
            { title: 'movie_id',     field: 'movie_id',             width: 90,  sorter: 'number' },
        ],
    });
    table.on('dataLoaded', function (d) { set('Loaded ' + d.length + ' session' + (d.length === 1 ? '' : 's') + '.', 'ok'); });
    table.on('ajaxError', function () { set('Failed to load. Try refreshing.', 'error'); });

    var btn = document.getElementById('ca-import-btn');
    var input = document.getElementById('ca-import-file');
    btn.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () {
        var file = input.files[0];
        if (!file) return;
        if (!confirm('Submit "' + file.name + '" for admin review? Your sessions will not change until an admin approves.')) {
            input.value = '';
            return;
        }
        btn.disabled = true;
        set('Uploading…');
        var fd = new FormData();
        fd.append('file', file);
        fetch('<?= $this->Url->build('/api/b2b/sessions/import') ?>', {
            method: 'POST', body: fd, credentials: 'include',
        }).then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
          .then(function (r) {
              if (!r.ok) {
                  var msg = r.body.error || 'Import failed.';
                  if (r.body.errors && r.body.errors.length) {
                      msg += ' First few: ' + r.body.errors.slice(0, 3)
                          .map(function (e) { return 'row ' + e.row + ' / ' + e.field + ': ' + e.message; })
                          .join('  |  ');
                  }
                  set(msg, 'error');
                  return;
              }
              set('Submitted for admin review: ' + (r.body.summary || (r.body.rows + ' rows')) + '. You\'ll be emailed once it\'s approved or sent back.', 'ok');
              table.replaceData();
          }).catch(function (e) { set('Network error: ' + e.message, 'error'); })
            .finally(function () { btn.disabled = false; input.value = ''; });
    });
}());
</script>
