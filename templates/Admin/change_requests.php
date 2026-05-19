<?php
/** @var \App\View\AppView $this */
$this->assign('title', 'Change requests');
?>
<link href="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/css/tabulator.min.css" rel="stylesheet">
<style>
    .cr-toolbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:12px 16px; background:#fafaf7; border:1px solid #e0ddd6; border-radius:6px; margin:0 0 12px; }
    .cr-toolbar h2 { font-size:15px; margin:0; flex:1; }
    .cr-pill {
        display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600;
        text-transform:uppercase; letter-spacing:0.04em;
    }
    .cr-pill--pending  { background:#fff7e6; color:#8a5a00; }
    .cr-pill--approved { background:#e6f7ee; color:#1D9E75; }
    .cr-pill--rejected { background:#fbe7e7; color:#A32D2D; }
    .ca-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; font-size:13px; font-weight:600; border-radius:4px; border:1px solid #ccc; cursor:pointer; background:#fff; color:#1a1a1a; }
    .ca-btn--xs { padding:4px 10px; font-size:11px; }
    .ca-btn--primary { background:#1D9E75; border-color:#1D9E75; color:#fff; }
    .ca-btn--danger  { background:#A32D2D; border-color:#A32D2D; color:#fff; }
    .ca-btn--ghost   { background:#fff; }
    .ca-btn[disabled],.ca-btn--disabled { opacity:0.55; cursor:not-allowed; }
    #cr-status { font-size:13px; margin:8px 16px 0; min-height:1.4em; color:#666; }
    #cr-status.is-error { color:#A32D2D; }
    #cr-status.is-ok    { color:#1D9E75; }
    #cr-grid { margin:0 16px 16px; }
    /* detail panel */
    .cr-detail {
        display:none; margin: 0 16px 16px; padding: 16px;
        background:#fff; border:1px solid #e0ddd6; border-radius:6px;
    }
    .cr-detail.is-open { display:block; }
    .cr-detail h3 { margin: 0 0 8px; font-size: 15px; }
    .cr-detail__meta { font-size: 12px; color: #666; margin: 0 0 12px; }
    .cr-detail__rows { max-height: 320px; overflow:auto; border:1px solid #eee; border-radius:4px; }
    .cr-detail__rows table { width:100%; border-collapse: collapse; font-size: 12px; }
    .cr-detail__rows th, .cr-detail__rows td { padding: 6px 8px; border-bottom: 1px solid #f0f0f0; text-align:left; }
    .cr-detail__rows th { background: #fafaf7; position: sticky; top: 0; }
    .cr-detail__rows .cr-changed { background: #fffbe6; }
    .cr-detail__actions { margin-top: 12px; display:flex; gap: 8px; }
</style>

<div class="cr-toolbar">
    <h2>Change requests</h2>
    <span style="font-size:12px; color:#666;">B2B operator-submitted edits. Approve to apply; reject to drop with an optional reason.</span>
</div>
<p id="cr-status">Loading…</p>
<div id="cr-grid"></div>

<div class="cr-detail" id="cr-detail" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
<script>
(function () {
    var status = document.getElementById('cr-status');
    var detail = document.getElementById('cr-detail');
    function set(msg, kind) { status.textContent = msg; status.className = kind ? 'is-' + kind : ''; }

    function statusPill(v) {
        var cls = 'cr-pill cr-pill--' + (v || 'pending');
        return '<span class="' + cls + '">' + (v || 'pending') + '</span>';
    }

    function actionsFormatter(cell) {
        var row = cell.getRow().getData();
        var rid = row.id;
        var pending = row.status === 'pending';
        var review = '<button class="ca-btn ca-btn--xs ca-btn--ghost" data-action="view" data-rid="' + rid + '">View</button>';
        if (!pending) return review;
        return review
            + ' <button class="ca-btn ca-btn--xs ca-btn--primary" data-action="approve" data-rid="' + rid + '">✓ Approve</button>'
            + ' <button class="ca-btn ca-btn--xs ca-btn--danger"  data-action="reject"  data-rid="' + rid + '">✗ Reject</button>';
    }

    var table = new Tabulator('#cr-grid', {
        ajaxURL: '<?= $this->Url->build('/admin/change-requests.json') ?>',
        layout: 'fitDataStretch',
        height: '50vh',
        placeholder: 'No change requests yet.',
        initialSort: [{ column: 'created', dir: 'desc' }],
        columns: [
            { title:'id', field:'id', width:60, sorter:'number' },
            { title:'Cinema', field:'cinema_name', width:200 },
            { title:'Submitter', field:'submitter_email', width:220 },
            { title:'Type', field:'entity_type', width:90 },
            { title:'Summary', field:'summary', width:200 },
            { title:'Status', field:'status', width:110, formatter: function (cell) { return statusPill(cell.getValue()); } },
            { title:'Submitted', field:'created', width:140, sorter:'datetime' },
            { title:'Reviewed', field:'reviewed_at', width:140, sorter:'datetime' },
            { title:'Actions', field:'__actions', width:240, formatter: actionsFormatter, headerSort:false },
        ],
    });
    table.on('dataLoaded', function (d) { set(d.length === 0 ? 'No change requests yet.' : 'Loaded ' + d.length + ' request(s).', 'ok'); });
    table.on('ajaxError', function () { set('Failed to load.', 'error'); });

    var SESSION_COLS = ['id','movie_id','caption_type','session_date','session_time_display','session_start','booking_url','is_accessible'];
    var CINEMA_COLS  = ['id','chain','state_code','cinema_name','address','cinema_url','is_active'];

    function renderDetail(d) {
        var rows = d.proposed || [];
        var cur  = d.current || {};
        var head = '<h3>Request #' + d.id + ' - ' + d.entity_type + ' ' + statusPill(d.status) + '</h3>'
                 + '<p class="cr-detail__meta">From ' + (d.submitter && d.submitter.email || '?') + ' for ' + (d.cinema && d.cinema.cinema_name || '?') + ' · ' + d.summary + '</p>';
        var cols = d.entity_type === 'cinemas' ? CINEMA_COLS : SESSION_COLS;
        var html = '<div class="cr-detail__rows"><table><thead><tr><th>State</th>';
        cols.forEach(function (c) { html += '<th>' + c + '</th>'; });
        html += '</tr></thead><tbody>';
        rows.forEach(function (r) {
            var existing = r.id && cur[r.id] ? cur[r.id] : null;
            if (existing) {
                html += '<tr><td>before</td>';
                cols.forEach(function (c) { html += '<td>' + (existing[c] != null ? existing[c] : '') + '</td>'; });
                html += '</tr>';
                html += '<tr class="cr-changed"><td>after</td>';
                cols.forEach(function (c) {
                    var v = r[c] != null ? r[c] : '';
                    var changed = String(existing[c] != null ? existing[c] : '') !== String(v);
                    html += '<td' + (changed ? ' style="font-weight:600"' : '') + '>' + v + '</td>';
                });
                html += '</tr>';
            } else {
                html += '<tr class="cr-changed"><td>NEW</td>';
                cols.forEach(function (c) { html += '<td>' + (r[c] != null ? r[c] : '') + '</td>'; });
                html += '</tr>';
            }
        });
        html += '</tbody></table></div>';

        // Source-of-truth preview: list the ids that will be deleted on
        // approval (current scope - payload ids). Sessions only; cinemas
        // change-requests are exactly one row, no scope deletes.
        var deletePreview = '';
        if (d.entity_type === 'sessions' && d.will_delete_ids && d.will_delete_ids.length) {
            deletePreview = '<p class="cr-detail__meta" style="color:#A32D2D">'
                          + '⚠ Approving will also <strong>delete ' + d.will_delete_ids.length + ' existing session(s)</strong> '
                          + 'currently in the database for this cinema that are not in the operator\'s file '
                          + '(source-of-truth import).<br>Session ids: ' + d.will_delete_ids.join(', ')
                          + '</p>';
        }

        var actions = '';
        if (d.status === 'pending') {
            actions = deletePreview
                    + '<div class="cr-detail__actions">'
                    + '<button class="ca-btn ca-btn--primary" data-action="approve" data-rid="' + d.id + '">✓ Approve and apply</button> '
                    + '<button class="ca-btn ca-btn--danger"  data-action="reject"  data-rid="' + d.id + '">✗ Reject</button>'
                    + '</div>';
        } else if (d.admin_note) {
            actions = '<p class="cr-detail__meta">Admin note: ' + d.admin_note + '</p>';
        }

        detail.innerHTML = head + html + actions;
        detail.classList.add('is-open');
    }

    document.body.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');
        var rid    = parseInt(btn.getAttribute('data-rid'), 10);
        if (!rid) return;

        if (action === 'view') {
            fetch('<?= $this->Url->build('/admin/change-requests') ?>/' + rid + '.json', { credentials: 'include' })
                .then(function (r) { return r.json(); })
                .then(renderDetail)
                .catch(function () { set('Could not load detail.', 'error'); });
            return;
        }
        if (action === 'approve') {
            if (!confirm('Apply request #' + rid + ' to the live database?')) return;
            btn.disabled = true;
            fetch('<?= $this->Url->build('/admin/change-requests/approve') ?>', {
                method: 'POST', credentials: 'include',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + encodeURIComponent(rid),
            }).then(function (r) { return r.json(); }).then(function (res) {
                btn.disabled = false;
                if (res.error) { set('Approve failed: ' + res.error, 'error'); return; }
                set('Applied ' + (res.applied || 0) + ' row(s).', 'ok');
                detail.classList.remove('is-open');
                table.replaceData();
            });
            return;
        }
        if (action === 'reject') {
            var reason = prompt('Reason (optional, sent to operator):', '') || '';
            btn.disabled = true;
            fetch('<?= $this->Url->build('/admin/change-requests/reject') ?>', {
                method: 'POST', credentials: 'include',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + encodeURIComponent(rid) + '&reason=' + encodeURIComponent(reason),
            }).then(function (r) { return r.json(); }).then(function (res) {
                btn.disabled = false;
                if (res.error) { set('Reject failed: ' + res.error, 'error'); return; }
                set('Rejected request #' + rid + '.', 'ok');
                detail.classList.remove('is-open');
                table.replaceData();
            });
        }
    });
}());
</script>
