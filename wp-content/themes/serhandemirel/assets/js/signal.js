/**
 * Signal look: day/night switch, the bar that hides on the way down,
 * the pointer light and the "my part" filter on the home page projects.
 * No libraries.
 */
(function () {
    var root = document.documentElement;
    var cfg = window.sdSignal || {};
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // --- Day / night ---
    function label(btn) {
        var light = root.getAttribute('data-mode') === 'light';
        btn.setAttribute('aria-label', light ? (cfg.toNight || 'Switch to night mode') : (cfg.toDay || 'Switch to day mode'));
        btn.setAttribute('aria-pressed', light ? 'true' : 'false');
    }
    document.querySelectorAll('[data-sg-mode]').forEach(function (btn) {
        label(btn);
        btn.addEventListener('click', function () {
            var next = root.getAttribute('data-mode') === 'light' ? 'dark' : 'light';
            root.setAttribute('data-mode', next);
            try { localStorage.setItem('sd-mode', next); } catch (e) { /* private mode */ }
            var meta = document.querySelector('meta[name="color-scheme"]');
            if (meta) { meta.setAttribute('content', next); }
            document.querySelectorAll('[data-sg-mode]').forEach(label);
        });
    });

    // --- Top bar hides on the way down, returns on the way up ---
    var nav = document.getElementById('sg-nav');
    var menu = document.getElementById('mobile-fullscreen-menu');
    var last = 0;
    var ticking = false;
    if (nav) {
        window.addEventListener('scroll', function () {
            if (ticking) { return; }
            ticking = true;
            window.requestAnimationFrame(function () {
                var y = window.pageYOffset;
                var menuOpen = menu && menu.classList.contains('opacity-100');
                nav.classList.toggle('is-hidden', y > 200 && y > last && !menuOpen && !nav.contains(document.activeElement));
                last = y;
                ticking = false;
            });
        }, { passive: true });
    }

    // --- Pointer light ---
    if (!reduceMotion && window.matchMedia('(pointer: fine)').matches) {
        var frame = 0;
        window.addEventListener('pointermove', function (e) {
            if (frame) { return; }
            frame = window.requestAnimationFrame(function () {
                document.body.style.setProperty('--mx', e.clientX + 'px');
                document.body.style.setProperty('--my', e.clientY + 'px');
                frame = 0;
            });
        }, { passive: true });
    }

    // --- Projects: filter by my part ---
    var work = document.querySelector('[data-sg-work]');
    if (work) {
        var buttons = work.querySelectorAll('[data-sg-part]');
        var cards = work.querySelectorAll('.sg-card');
        var empty = work.querySelector('[data-sg-empty]');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var part = btn.getAttribute('data-sg-part');
                var shown = 0;
                buttons.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
                cards.forEach(function (card) {
                    var show = part === 'all' || card.getAttribute('data-part') === part;
                    card.hidden = !show;
                    if (show) {
                        shown++;
                        if (!reduceMotion && card.animate) {
                            card.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 300, easing: 'ease-out' });
                        }
                    }
                });
                if (empty) { empty.hidden = shown > 0; }
            });
        });
    }
})();
