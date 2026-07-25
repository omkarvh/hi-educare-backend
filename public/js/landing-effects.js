/* Public-site effects layer. Individually toggled from Appearance settings
   via window.lpFx = { progress: bool, reveal: bool }. Page infrastructure —
   sections never ship their own copies of these behaviors. */
(function () {
    'use strict';
    var cfg = window.lpFx || {};
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // ── Scroll progress bar ──
    if (cfg.progress) {
        var bar = document.createElement('div');
        bar.className = 'lp-progress-bar';
        document.body.appendChild(bar);
        var onScroll = function () {
            var h = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.width = (h > 0 ? (window.scrollY / h) * 100 : 0) + '%';
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // ── Reveal-on-scroll for landing sections ──
    if (cfg.reveal && 'IntersectionObserver' in window) {
        var targets = document.querySelectorAll('main > div[id] > section, main > section.lp-section');
        if (targets.length) {
            var obs = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('lp-rv-in');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });
            targets.forEach(function (el, i) {
                // First section is above the fold — never hide it behind a reveal.
                if (i === 0) return;
                el.classList.add('lp-rv');
                obs.observe(el);
            });
        }
    }
})();
