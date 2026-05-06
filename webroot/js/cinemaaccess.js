/* CinemaAccess – client-side interactions */

(function () {
    'use strict';

    /* ── Sort select ────────────────────────────────────── */
    document.querySelectorAll('[data-ca-sort]').forEach(function (sel) {
        sel.addEventListener('change', function () {
            var grid = document.querySelector('[data-ca-movie-grid]');
            if (!grid) return;
            var cards = Array.from(grid.querySelectorAll('[data-ca-movie-card]'));
            var desc  = this.value === 'alpha-desc';
            cards.sort(function (a, b) {
                var ta = (a.dataset.title || '').toLowerCase();
                var tb = (b.dataset.title || '').toLowerCase();
                return desc ? tb.localeCompare(ta) : ta.localeCompare(tb);
            });
            cards.forEach(function (c) { grid.appendChild(c); });
        });
    });

    /* ── View toggle (grid ↔ list) ──────────────────────── */
    document.querySelectorAll('[data-ca-view-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var grid = document.querySelector('[data-ca-movie-grid]');
            if (!grid) return;
            var view = this.dataset.caViewBtn;
            document.querySelectorAll('[data-ca-view-btn]').forEach(function (b) {
                b.classList.toggle('active', b.dataset.caViewBtn === view);
            });
            grid.classList.toggle('list-view', view === 'list');
        });
    });

    /* ── Load more ──────────────────────────────────────── */
    var loadMoreBtn = document.querySelector('[data-ca-load-more]');
    if (loadMoreBtn) {
        var grid    = document.querySelector('[data-ca-movie-grid]');
        var hidden  = grid ? Array.from(grid.querySelectorAll('[data-ca-movie-card].ca-hidden')) : [];
        var shown   = 0;
        var pgSize  = 10;

        function showNextBatch() {
            hidden.slice(shown, shown + pgSize).forEach(function (c) {
                c.classList.remove('ca-hidden');
                c.style.display = '';
            });
            shown += pgSize;
            var countEl = document.querySelector('[data-ca-movie-count]');
            if (countEl && grid) {
                var vis   = grid.querySelectorAll('[data-ca-movie-card]:not(.ca-hidden)').length;
                var total = grid.querySelectorAll('[data-ca-movie-card]').length;
                countEl.textContent = 'Showing ' + vis + ' of ' + total + ' movies';
            }
            if (shown >= hidden.length) { loadMoreBtn.style.display = 'none'; }
        }
        loadMoreBtn.addEventListener('click', showNextBatch);
    }

    /* ── Nav search → redirect ──────────────────────────── */
    var navSearchForm = document.querySelector('[data-ca-nav-search]');
    if (navSearchForm) {
        navSearchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var input  = this.querySelector('input');
            var q      = input ? input.value.trim() : '';
            var target = this.dataset.caNavSearch || '/movies';
            window.location.href = target + (q ? '?q=' + encodeURIComponent(q) : '');
        });
    }

    /* ── Sidebar: date buttons (auto-submit) ────────────── */
    document.querySelectorAll('[data-ca-date-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            // Mark active
            var form = this.closest('form');
            if (form) {
                form.querySelectorAll('[data-ca-date-btn]').forEach(function (b) {
                    b.classList.remove('active');
                });
            }
            this.classList.add('active');

            // Set hidden input
            var dateInput = form
                ? form.querySelector('[name="date"]')
                : document.querySelector('[name="date"]');
            if (dateInput) {
                dateInput.value = this.dataset.caDateBtn;
            }

            // Auto-submit the form
            if (form) { form.submit(); }
        });
    });

    /* ── Sidebar: clear all ─────────────────────────────── */
    document.querySelectorAll('[data-ca-clear-all]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var form = this.closest('form');
            if (!form) return;
            form.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = false; });
            form.querySelectorAll('input[type="text"], input[type="search"]').forEach(function (inp) { inp.value = ''; });
            form.querySelectorAll('select').forEach(function (sel) { sel.value = ''; });
            form.querySelectorAll('[data-ca-date-btn]').forEach(function (b) { b.classList.remove('active'); });
            var dateInput = form.querySelector('[name="date"]');
            if (dateInput) { dateInput.value = ''; }
            form.submit();
        });
    });

    /* ── Active nav link ────────────────────────────────── */
    var path = window.location.pathname;
    document.querySelectorAll('.ca-nav-link').forEach(function (link) {
        var href = link.getAttribute('href');
        if (href && (path === href || (href !== '/' && path.startsWith(href)))) {
            link.classList.add('active');
        }
    });

}());
