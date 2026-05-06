/* CinemaAccess – client-side interactions */

(function () {
    'use strict';

    var VIEW_PREF_KEY = 'ca_view_preference';
    var HIGH_CONTRAST_KEY = 'ca_high_contrast';
    var LITE_VIEW_URL = 'https://hearandsee.com.au/';

    function safeGetStorage(key) {
        try {
            return window.localStorage ? window.localStorage.getItem(key) : null;
        } catch (e) {
            return null;
        }
    }

    function safeSetStorage(key, value) {
        try {
            if (window.localStorage) {
                window.localStorage.setItem(key, value);
            }
        } catch (e) {}
    }

    function normaliseViewPreference(value) {
        return value === 'lite' ? 'lite' : 'full';
    }

    function hasFullViewOverride() {
        try {
            var params = new URLSearchParams(window.location.search);
            return params.get('view') === 'full' || params.get('ca_view') === 'full';
        } catch (e) {
            return /(?:\?|&)(view|ca_view)=full(?:&|$)/.test(window.location.search);
        }
    }

    function getCakePath() {
        if (document.body && document.body.dataset.caPath) {
            return document.body.dataset.caPath;
        }
        return window.location.pathname || '/';
    }

    function isHomePage() {
        var path = getCakePath();
        return path === '/' || path === '' || path === '/pages/home';
    }

    function applyViewPreferenceButtons(preference) {
        document.querySelectorAll('[data-ca-view-preference]').forEach(function (control) {
            var isActive = control.dataset.caViewPreference === preference;
            control.classList.toggle('is-active', isActive);
            control.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    function initViewPreferencePersistence() {
        var hasOverride = hasFullViewOverride();
        var preference = normaliseViewPreference(safeGetStorage(VIEW_PREF_KEY));

        if (hasOverride) {
            preference = 'full';
            safeSetStorage(VIEW_PREF_KEY, 'full');
        }

        applyViewPreferenceButtons(preference);

        if (!hasOverride && preference === 'lite' && isHomePage()) {
            window.location.href = LITE_VIEW_URL;
            return;
        }

        document.querySelectorAll('[data-ca-view-preference]').forEach(function (control) {
            control.addEventListener('click', function (event) {
                var requestedPreference = normaliseViewPreference(control.dataset.caViewPreference);
                safeSetStorage(VIEW_PREF_KEY, requestedPreference);
                applyViewPreferenceButtons(requestedPreference);

                if (requestedPreference === 'full') {
                    event.preventDefault();
                    return;
                }

                if (requestedPreference === 'lite') {
                    if (!control.getAttribute('href')) {
                        event.preventDefault();
                        window.location.href = LITE_VIEW_URL;
                    }
                }
            });
        });
    }

    function applyHighContrast(enabled) {
        document.documentElement.classList.toggle('ca-high-contrast', enabled);

        document.querySelectorAll('[data-ca-high-contrast]').forEach(function (button) {
            button.classList.toggle('is-active', enabled);
            button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            button.textContent = enabled ? 'Standard contrast' : 'High contrast';
        });
    }

    function initHighContrastMode() {
        var enabled = safeGetStorage(HIGH_CONTRAST_KEY) === 'on';
        applyHighContrast(enabled);

        document.querySelectorAll('[data-ca-high-contrast]').forEach(function (button) {
            button.addEventListener('click', function () {
                enabled = !document.documentElement.classList.contains('ca-high-contrast');
                safeSetStorage(HIGH_CONTRAST_KEY, enabled ? 'on' : 'off');
                applyHighContrast(enabled);
            });
        });
    }

    initViewPreferencePersistence();
    initHighContrastMode();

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
