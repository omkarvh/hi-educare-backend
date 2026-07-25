/*
 * topbar-progress.js  (spa_plan.md Phase 3)
 * -----------------------------------------------------------------------------
 * Slim YouTube/GitHub-style progress bar pinned to the top of the viewport. It
 * gives immediate feedback that a click registered and navigation is underway,
 * which cuts perceived wait time on full-page reloads.
 *
 * Because every navigation is a real full-page reload (two documents), we bridge
 * them with a sessionStorage flag: the OLD page starts the bar on click and sets
 * the flag; the NEW page sees the flag on load and runs a quick "arrive"
 * completion, so the bar visibly finishes instead of just vanishing.
 *
 * bfcache-safe: NO `beforeunload`/`unload` listeners (those disable the browser
 * back/forward cache). Back/forward restores fire `pageshow` with
 * `event.persisted === true`, where we simply clear the bar — the nav was
 * instant, so no progress should show.
 */
(function () {
    'use strict';

    var PENDING = 'pw_nav_pending';
    var bar = null;
    var trickle = null;
    var arriveTimer = null;

    function session() {
        try { return window.sessionStorage; } catch (e) { return null; }
    }

    function ensureBar() {
        if (bar) { return bar; }
        bar = document.getElementById('pw-progressbar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'pw-progressbar';
            bar.setAttribute('role', 'progressbar');
            bar.setAttribute('aria-hidden', 'true');
            (document.body || document.documentElement).appendChild(bar);
        }
        return bar;
    }

    function setWidth(pct) {
        ensureBar().style.width = pct + '%';
    }

    function show() {
        var b = ensureBar();
        b.classList.add('pw-active');
        b.setAttribute('aria-hidden', 'false');
    }

    function hide() {
        var b = ensureBar();
        b.classList.remove('pw-active');
        b.setAttribute('aria-hidden', 'true');
        // Reset width once the fade-out has played.
        setTimeout(function () { if (!b.classList.contains('pw-active')) { b.style.width = '0%'; } }, 350);
    }

    function clearTimers() {
        if (trickle) { clearInterval(trickle); trickle = null; }
        if (arriveTimer) { clearTimeout(arriveTimer); arriveTimer = null; }
    }

    /** Begin trickling toward ~90% (used on the OLD page after a click). */
    function start() {
        clearTimers();
        var width = 0;
        show();
        setWidth(8);
        trickle = setInterval(function () {
            width += (92 - width) * 0.14; // ease toward 92, never reaching it
            setWidth(Math.min(width, 92).toFixed(1));
        }, 250);
    }

    /** Quick fill-to-100 + fade (used on the NEW page when arriving from a click). */
    function arrive() {
        clearTimers();
        show();
        setWidth(80);
        // next frame -> rush to 100, then fade
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                setWidth(100);
                arriveTimer = setTimeout(hide, 300);
            });
        });
    }

    // ---- Qualify which link clicks start a navigation ------------------------

    function isPlainLeftClick(e) {
        return e.button === 0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey;
    }

    function shouldTrack(a) {
        if (!a || !a.href) { return false; }
        if (a.target && a.target !== '_self') { return false; }      // new tab/window
        if (a.hasAttribute('download')) { return false; }
        if (a.dataset && a.dataset.noProgress !== undefined) { return false; }
        var href = a.getAttribute('href') || '';
        if (href === '' || href[0] === '#') { return false; }         // in-page anchor
        var proto = (a.protocol || '').toLowerCase();
        if (proto === 'javascript:' || proto === 'mailto:' || proto === 'tel:') { return false; }
        if (a.origin && a.origin !== window.location.origin) { return false; } // external
        // Same-page hash navigation (same path, only fragment differs) — no reload.
        if (a.hash && a.pathname === window.location.pathname && a.search === window.location.search) {
            return false;
        }
        return true;
    }

    function onClick(e) {
        if (!isPlainLeftClick(e)) { return; }
        var a = e.target.closest ? e.target.closest('a') : null;
        if (!shouldTrack(a)) { return; }
        var s = session();
        if (s) { try { s.setItem(PENDING, '1'); } catch (err) {} }
        start();
    }

    // ---- Lifecycle -----------------------------------------------------------

    function init() {
        var s = session();
        var pending = s && s.getItem(PENDING);
        if (pending) {
            try { s.removeItem(PENDING); } catch (err) {}
            arrive(); // we arrived here from an in-app click -> finish the bar
        }
        document.addEventListener('click', onClick, true);
    }

    // Back/forward bfcache restore: instant nav, so kill any bar and the flag.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            clearTimers();
            var s = session();
            if (s) { try { s.removeItem(PENDING); } catch (err) {} }
            hide();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
