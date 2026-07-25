/*
 * sidebar-persistence.js  (spa_plan.md Phase 2)
 * -----------------------------------------------------------------------------
 * Every sidebar click is a full-page reload, which resets the sidebar scroll
 * position and any treeview groups the user opened — so on deep menus they lose
 * their place. This restores both from sessionStorage so navigation *feels* like
 * the sidebar never reloaded.
 *
 * Notes / gotchas this handles:
 *   - AdminLTE wraps the sidebar in OverlayScrollbars, so the element that
 *     actually scrolls is `.main-sidebar .os-viewport`, NOT `.main-sidebar` or
 *     `.sidebar`. We fall back to the native `.sidebar` when OS is inactive
 *     (e.g. mobile / OS disabled).
 *   - OverlayScrollbars initialises inside adminlte.min.js on DOM ready, so the
 *     viewport may not exist yet when this runs. We poll a few frames for it and
 *     restore the instant it appears, keeping the scroll jump imperceptible.
 *   - No `beforeunload`/`unload` handler (those disable the browser bfcache).
 *     Scroll is saved continuously via a debounced scroll listener; open groups
 *     are saved shortly after each sidebar interaction.
 *   - Collapsed/expanded state is intentionally NOT handled here — AdminLTE's
 *     built-in `sidebar_collapse_remember` config owns that.
 */
(function () {
    'use strict';

    var SCROLL_KEY = 'pw_sidebar_scroll';
    var GROUPS_KEY = 'pw_sidebar_open_groups';

    function store() {
        try { return window.sessionStorage; } catch (e) { return null; }
    }

    /** The element that actually scrolls (OverlayScrollbars viewport, else native sidebar). */
    function scrollEl() {
        return document.querySelector('.main-sidebar .os-viewport')
            || document.querySelector('.main-sidebar .sidebar')
            || null;
    }

    /** Trimmed label of a treeview parent's toggle link, used as a stable key. */
    function labelOf(navItem) {
        var p = navItem.querySelector(':scope > .nav-link > p');
        return p ? p.textContent.trim() : '';
    }

    // ---- Open treeview groups -----------------------------------------------

    function readOpenGroups() {
        var labels = [];
        document.querySelectorAll('.nav-sidebar .nav-item.menu-open').forEach(function (item) {
            var l = labelOf(item);
            if (l) { labels.push(l); }
        });
        return labels;
    }

    function saveOpenGroups() {
        var s = store();
        if (!s) { return; }
        try { s.setItem(GROUPS_KEY, JSON.stringify(readOpenGroups())); } catch (e) {}
    }

    function openItem(navItem) {
        if (!navItem || navItem.classList.contains('menu-open')) { return; }
        navItem.classList.add('menu-open');
        var tree = navItem.querySelector(':scope > .nav-treeview');
        if (tree) { tree.style.display = 'block'; }
        // Open any ancestor treeview so a nested item is actually visible.
        var parentTree = navItem.parentElement && navItem.parentElement.closest('.nav-treeview');
        if (parentTree) {
            var ancestor = parentTree.closest('.nav-item.has-treeview');
            if (ancestor) { openItem(ancestor); }
        }
    }

    function restoreOpenGroups() {
        var s = store();
        if (!s) { return; }
        var labels;
        try { labels = JSON.parse(s.getItem(GROUPS_KEY) || '[]'); } catch (e) { return; }
        if (!labels || !labels.length) { return; }
        var wanted = {};
        labels.forEach(function (l) { wanted[l] = true; });
        document.querySelectorAll('.nav-sidebar .nav-item.has-treeview').forEach(function (item) {
            if (wanted[labelOf(item)]) { openItem(item); }
        });
    }

    // ---- Scroll position -----------------------------------------------------

    function saveScroll(el) {
        var s = store();
        if (!s || !el) { return; }
        try { s.setItem(SCROLL_KEY, String(el.scrollTop)); } catch (e) {}
    }

    function restoreScroll(el) {
        var s = store();
        if (!s || !el) { return; }
        var v = parseInt(s.getItem(SCROLL_KEY) || '0', 10);
        if (v > 0) { el.scrollTop = v; }
    }

    function debounce(fn, wait) {
        var t;
        return function () {
            clearTimeout(t);
            t = setTimeout(fn, wait);
        };
    }

    // ---- Wire-up -------------------------------------------------------------

    function init() {
        restoreOpenGroups();

        // Poll a handful of frames for the scroll viewport (OverlayScrollbars
        // may not have created it yet), then restore + start saving.
        var tries = 0;
        (function waitForViewport() {
            var el = scrollEl();
            if (el) {
                restoreScroll(el);
                var saver = debounce(function () { saveScroll(el); }, 150);
                el.addEventListener('scroll', saver, { passive: true });
                return;
            }
            if (tries++ < 60) { requestAnimationFrame(waitForViewport); }
        })();

        // Persist open-group state shortly after any sidebar interaction
        // (AdminLTE updates the menu-open classes on click).
        var sidebar = document.querySelector('.main-sidebar');
        if (sidebar) {
            sidebar.addEventListener('click', function () {
                setTimeout(saveOpenGroups, 50);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
