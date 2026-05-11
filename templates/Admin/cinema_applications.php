<?php
/** @var \App\View\AppView $this */
$this->assign('title', 'Cinema applications');
?>
<link href="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/css/tabulator.min.css" rel="stylesheet">
<style>
    .ca-table-toolbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:12px 16px; background:#fafaf7; border:1px solid #e0ddd6; border-radius:6px; margin:0 0 12px; }
    .ca-table-toolbar h2 { font-size:15px; margin:0; flex:1; }
    .ca-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; font-size:13px; font-weight:600; border-radius:4px; border:1px solid #ccc; cursor:pointer; }
    .ca-btn--primary { background:#1D9E75; border-color:#1D9E75; color:#fff; }
    .ca-btn--danger { background:#A32D2D; border-color:#A32D2D; color:#fff; }
    .ca-btn--xs { padding:4px 10px; font-size:11px; }
    .ca-btn[disabled] { opacity:0.55; cursor:not-allowed; }
    #ca-status { font-size:13px; margin:8px 16px 0; min-height:1.4em; color:#666; }
    #ca-status.is-error { color:#A32D2D; }
    #ca-status.is-ok    { color:#1D9E75; }
    #ca-grid { margin:0 16px 16px; }
    .ca-empty { padding:32px 16px; text-align:center; color:#888; }
</style>

<div class="ca-table-toolbar">
    <h2>Cinema applications</h2>
    <span style="font-size:12px; color:#666;">Approve to link the applicant to a new cinema_sources row (chain: Independent). Reject to delete the account.</span>
</div>
<p id="ca-status">Loading…</p>
<div id="ca-grid"></div>

<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
<script>
(function () {
    var status = document.getElementById('ca-status');
    function set(msg, kind) { status.textContent = msg; status.className = kind ? 'is-' + kind : ''; }

    function actionsFormatter(cell) {
        var row = cell.getRow().getData();
        return '<button class="ca-btn ca-btn--primary ca-btn--xs" data-action="approve" data-uid="' + row.user_id + '" data-name="' + (row.name || '').replace(/"/g, '&quot;') + '">✓ Approve</button> '
             + '<button class="ca-btn ca-btn--danger ca-btn--xs"  data-action="reject"  data-uid="' + row.user_id + '" data-name="' + (row.name || '').replace(/"/g, '&quot;') + '">✗ Reject</button>';
    }

    var table = new Tabulator('#ca-grid', {
        ajaxURL: '<?= $this->Url->build('/admin/cinema-applications.json') ?>',
        layout: 'fitDataStretch',
        height: '65vh',
        placeholder: 'No pending applications.',
        columns: [
            { title:'Name', field:'name', width:180 },
            { title:'Email', field:'email', width:240 },
            { title:'Cinema', field:'cinema_name', width:200 },
            { title:'ABN', field:'abn', width:130 },
            { title:'State', field:'state_code', width:80 },
            { title:'Address', field:'address', width:280 },
            { title:'Applied', field:'applied', width:140, sorter:'datetime' },
            { title:'Actions', field:'__actions', width:220, formatter: actionsFormatter, headerSort:false },
        ],
    });
    table.on('dataLoaded', function (d) { set(d.length === 0 ? 'No pending applications.' : 'Loaded ' + d.length + ' pending application(s).', 'ok'); });
    table.on('ajaxError', function () { set('Failed to load.', 'error'); });

    document.getElementById('ca-grid').addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');
        var uid    = parseInt(btn.getAttribute('data-uid'), 10);
        var name   = btn.getAttribute('data-name');
        if (!uid) return;

        if (action === 'approve') {
            if (!confirm('Approve ' + name + "? Their cinema will be added to /cinemas and they'll be able to sign in.")) return;
            btn.disabled = true;
            fetch('<?= $this->Url->build('/admin/cinema-applications/approve') ?>', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'user_id=' + encodeURIComponent(uid),
            }).then(function (r) { return r.json(); }).then(function (res) {
                btn.disabled = false;
                if (res.error) { set('Approve failed: ' + res.error, 'error'); return; }
                set('Approved ' + name + '. They have been emailed.', 'ok');
                table.replaceData();
            });
        } else if (action === 'reject') {
            var reason = prompt('Reject ' + name + "? This deletes the account. They'll be notified by email; reason (optional):", '');
            if (reason === null) return;
            btn.disabled = true;
            fetch('<?= $this->Url->build('/admin/cinema-applications/reject') ?>', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'user_id=' + encodeURIComponent(uid) + '&reason=' + encodeURIComponent(reason),
            }).then(function (r) { return r.json(); }).then(function (res) {
                btn.disabled = false;
                if (res.error) { set('Reject failed: ' + res.error, 'error'); return; }
                set('Rejected ' + name + ' (deleted).', 'ok');
                table.replaceData();
            });
        }
    });
}());
</script>
