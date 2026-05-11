<?php
/** @var \App\View\AppView $this */
$this->assign('title', 'User manager');
?>
<link href="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/css/tabulator.min.css" rel="stylesheet">
<style>
    .ca-table-toolbar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:12px 16px; background:#fafaf7; border:1px solid #e0ddd6; border-radius:6px; margin:0 0 12px; }
    .ca-table-toolbar h2 { font-size:15px; margin:0; flex:1; }
    .ca-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; font-size:13px; font-weight:600; border-radius:4px; border:1px solid #ccc; cursor:pointer; text-decoration:none; }
    .ca-btn--primary { background:#f5c400; border-color:#f5c400; color:#1a1a1a; }
    .ca-btn--secondary { background:#fff; color:#1a1a1a; }
    .ca-btn--danger { background:#A32D2D; border-color:#A32D2D; color:#fff; }
    .ca-btn--xs { padding:4px 10px; font-size:11px; }
    .ca-btn[disabled] { opacity:0.55; cursor:not-allowed; }
    #ca-status { font-size:13px; margin:8px 16px 0; min-height:1.4em; color:#666; }
    #ca-status.is-error { color:#A32D2D; }
    #ca-status.is-ok    { color:#1D9E75; }
    #ca-grid { margin:0 16px 16px; }

    /* Modal */
    .hs-modal-backdrop { position:fixed; inset:0; background:rgba(0,0,0,0.5); display:none; align-items:center; justify-content:center; z-index:1000; }
    .hs-modal-backdrop.is-open { display:flex; }
    .hs-modal { background:#fff; padding:24px; border-radius:8px; min-width:360px; max-width:480px; box-shadow:0 8px 32px rgba(0,0,0,0.2); }
    .hs-modal h3 { margin:0 0 16px; font-size:16px; }
    .hs-modal label { display:block; margin:12px 0 4px; font-size:12px; font-weight:600; color:#333; }
    .hs-modal input, .hs-modal select { width:100%; padding:8px 10px; font-size:13px; border:1px solid #ccc; border-radius:4px; box-sizing:border-box; }
    .hs-modal__actions { display:flex; gap:8px; justify-content:flex-end; margin-top:20px; }
    .hs-modal__hint { font-size:11px; color:#666; margin:4px 0 0; }
    .hs-modal__result { margin-top:12px; padding:10px; background:#f0f9f4; border:1px solid #4caf50; border-radius:4px; font-size:12px; font-family:monospace; word-break:break-all; }
</style>

<div class="ca-table-toolbar">
    <h2>User manager</h2>
    <a href="<?= $this->Url->build('/admin/user-manager/export') ?>" target="_blank" rel="noopener" class="ca-btn ca-btn--primary">⬇ Export to Excel</a>
    <button type="button" id="ca-add-user" class="ca-btn ca-btn--secondary">＋ Add user</button>
</div>
<p id="ca-status">Loading…</p>
<div id="ca-grid"></div>

<!-- Add user modal -->
<div class="hs-modal-backdrop" id="ca-add-modal" role="dialog" aria-label="Add user">
  <div class="hs-modal">
    <h3>Add user</h3>
    <form id="ca-add-form">
      <label for="ca-add-name">Name</label>
      <input type="text" id="ca-add-name" name="name" required>

      <label for="ca-add-email">Email</label>
      <input type="email" id="ca-add-email" name="email" required>

      <label for="ca-add-role">Role</label>
      <select id="ca-add-role" name="role">
        <option value="user">Customer (user)</option>
        <option value="cinema">Cinema operator</option>
        <option value="admin">Admin</option>
      </select>

      <label for="ca-add-password">Password (optional)</label>
      <input type="text" id="ca-add-password" name="password" placeholder="Leave blank to auto-generate">
      <p class="hs-modal__hint">If blank, we generate a 12-char password and show it to you once.</p>

      <p id="ca-add-error" style="color:#A32D2D; font-size:12px; margin:8px 0 0; display:none;"></p>
      <div class="hs-modal__result" id="ca-add-result" style="display:none;"></div>

      <div class="hs-modal__actions">
        <button type="button" class="ca-btn ca-btn--secondary" id="ca-add-cancel">Cancel</button>
        <button type="submit" class="ca-btn ca-btn--primary">Create</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tabulator-tables@5.5.2/dist/js/tabulator.min.js"></script>
<script>
(function () {
    var status = document.getElementById('ca-status');
    function set(msg, kind) { status.textContent = msg; status.className = kind ? 'is-' + kind : ''; }

    function actionsFormatter(cell) {
        var row = cell.getRow().getData();
        var btnReset = '<button class="ca-btn ca-btn--secondary ca-btn--xs" data-action="reset" data-uid="' + row.id + '" data-email="' + (row.email || '').replace(/"/g, '&quot;') + '">Reset password</button>';
        var btnDelete = '<button class="ca-btn ca-btn--danger ca-btn--xs" data-action="delete" data-uid="' + row.id + '" data-name="' + (row.name || '').replace(/"/g, '&quot;') + '">Delete</button>';
        return btnReset + ' ' + btnDelete;
    }

    var table = new Tabulator('#ca-grid', {
        ajaxURL: '<?= $this->Url->build('/admin/user-manager.json') ?>',
        layout: 'fitDataStretch',
        height: '65vh',
        pagination: true,
        paginationSize: 50,
        movableColumns: true,
        columns: [
            { title:'id', field:'id', width:70, sorter:'number', frozen:true },
            { title:'Name', field:'name', width:200, headerFilter:'input' },
            { title:'Email', field:'email', width:240, headerFilter:'input' },
            { title:'Role', field:'role', width:140, headerFilter:'list', headerFilterParams:{ values:{ '':'All', user:'user', cinema:'cinema', admin:'admin' } } },
            { title:'Joined', field:'created', width:120, sorter:'date' },
            { title:'Actions', field:'__actions', width:260, formatter: actionsFormatter, headerSort:false },
        ],
    });
    table.on('dataLoaded', function (d) { set('Loaded ' + d.length + ' users.', 'ok'); });
    table.on('ajaxError', function () { set('Failed to load.', 'error'); });

    // Row actions via event delegation
    document.getElementById('ca-grid').addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-action]');
        if (!btn) return;
        ev.preventDefault();
        var action = btn.getAttribute('data-action');
        var uid    = parseInt(btn.getAttribute('data-uid'), 10);
        if (!uid) return;

        if (action === 'reset') {
            var email = btn.getAttribute('data-email');
            if (!confirm('Send a password-reset link to ' + email + '?')) return;
            btn.disabled = true;
            fetch('<?= $this->Url->build('/admin/user-manager/reset-link') ?>', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'user_id=' + encodeURIComponent(uid),
            })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    btn.disabled = false;
                    if (res.error) { set('Reset failed: ' + res.error, 'error'); return; }
                    if (res.sent) {
                        set('Reset link sent to ' + email + ' (expires in ' + res.expires_in + '). Ask them to check spam if its not in their inbox.', 'ok');
                    } else {
                        prompt('Mail failed: ' + (res.mail_error || 'unknown') + '. Copy this link manually:', res.reset_url);
                        set('Reset link generated but mail failed. Copied to clipboard prompt above.', 'error');
                    }
                });
        } else if (action === 'delete') {
            var name = btn.getAttribute('data-name');
            if (!confirm('Delete ' + name + '? This wipes their saved movies, cinemas and preferences too. Cannot be undone.')) return;
            btn.disabled = true;
            fetch('<?= $this->Url->build('/admin/user-manager/delete') ?>', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'user_id=' + encodeURIComponent(uid),
            })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    btn.disabled = false;
                    if (res.error) { set('Delete failed: ' + res.error, 'error'); return; }
                    set('Deleted user ' + uid + '.', 'ok');
                    table.replaceData();
                });
        }
    });

    // Add user modal wiring
    var modal = document.getElementById('ca-add-modal');
    var addForm = document.getElementById('ca-add-form');
    var addErr = document.getElementById('ca-add-error');
    var addResult = document.getElementById('ca-add-result');
    function showErr(msg) { addErr.style.display = 'block'; addErr.textContent = msg; }
    function clearMsgs() { addErr.style.display = 'none'; addResult.style.display = 'none'; addErr.textContent=''; addResult.textContent=''; }
    document.getElementById('ca-add-user').addEventListener('click', function () {
        clearMsgs();
        addForm.reset();
        modal.classList.add('is-open');
    });
    document.getElementById('ca-add-cancel').addEventListener('click', function () { modal.classList.remove('is-open'); });
    modal.addEventListener('click', function (ev) { if (ev.target === modal) modal.classList.remove('is-open'); });

    addForm.addEventListener('submit', function (ev) {
        ev.preventDefault();
        clearMsgs();
        var fd = new FormData(addForm);
        var params = new URLSearchParams();
        fd.forEach(function (v, k) { params.append(k, v); });

        fetch('<?= $this->Url->build('/admin/user-manager/create') ?>', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params.toString(),
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.error) { showErr(res.error); return; }
                if (res.generated && res.password) {
                    addResult.style.display = 'block';
                    addResult.textContent = 'Created user #' + res.user_id + '. One-time password (copy now, will not be shown again): ' + res.password;
                    set('User created.', 'ok');
                } else {
                    set('User created.', 'ok');
                    modal.classList.remove('is-open');
                }
                table.replaceData();
            })
            .catch(function () { showErr('Network error.'); });
    });
}());
</script>
