/**
 * Toast notification ringan (tanpa dependency).
 *
 * Dipakai oleh layout utama:
 *   Toast.success('...'), Toast.error('...'), Toast.warning('...'), Toast.info('...')
 *
 * Catatan: file ini dimuat langsung dari `public/js` (bukan lewat Vite),
 * sehingga seluruh gaya ditulis inline agar tidak bergantung pada kelas
 * Tailwind yang mungkin belum ter-compile.
 */
(function () {
    'use strict';

    var VARIANTS = {
        success: { accent: '#059669', bg: '#ecfdf5', border: '#a7f3d0', text: '#065f46', icon: '✓' },
        error:   { accent: '#dc2626', bg: '#fef2f2', border: '#fecaca', text: '#991b1b', icon: '!' },
        warning: { accent: '#d97706', bg: '#fffbeb', border: '#fde68a', text: '#92400e', icon: '!' },
        info:    { accent: '#0284c7', bg: '#f0f9ff', border: '#bae6fd', text: '#075985', icon: 'i' },
    };

    var DEFAULT_DURATION = 5000;

    var container = null;

    function ensureContainer() {
        if (container && document.body.contains(container)) {
            return container;
        }

        container = document.createElement('div');
        container.setAttribute('role', 'region');
        container.setAttribute('aria-label', 'Notifikasi');
        container.setAttribute('aria-live', 'polite');
        container.style.cssText = [
            'position:fixed',
            'top:1rem',
            'right:1rem',
            'z-index:2147483000',
            'display:flex',
            'flex-direction:column',
            'gap:.5rem',
            'width:min(24rem, calc(100vw - 2rem))',
            'pointer-events:none',
        ].join(';');

        document.body.appendChild(container);

        return container;
    }

    function remove(el) {
        if (!el || !el.parentNode) return;

        el.style.opacity = '0';
        el.style.transform = 'translateX(1rem)';

        window.setTimeout(function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, 180);
    }

    function show(type, message, options) {
        if (message === null || message === undefined) return null;

        var text = String(message).trim();
        if (text === '') return null;

        options = options || {};

        var variant = VARIANTS[type] || VARIANTS.info;
        var duration = typeof options.duration === 'number' ? options.duration : DEFAULT_DURATION;

        var wrap = ensureContainer();

        var el = document.createElement('div');
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.style.cssText = [
            'pointer-events:auto',
            'display:flex',
            'align-items:flex-start',
            'gap:.6rem',
            'padding:.7rem .8rem',
            'border-radius:.5rem',
            'border:1px solid ' + variant.border,
            'border-left:4px solid ' + variant.accent,
            'background:' + variant.bg,
            'color:' + variant.text,
            'box-shadow:0 6px 18px rgba(15,23,42,.12)',
            'font-family:Nunito,system-ui,-apple-system,Segoe UI,sans-serif',
            'font-size:.875rem',
            'line-height:1.35',
            'opacity:0',
            'transform:translateX(1rem)',
            'transition:opacity .18s ease, transform .18s ease',
        ].join(';');

        var icon = document.createElement('span');
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = variant.icon;
        icon.style.cssText = [
            'flex:0 0 auto',
            'width:1.25rem',
            'height:1.25rem',
            'border-radius:9999px',
            'display:inline-flex',
            'align-items:center',
            'justify-content:center',
            'font-size:.75rem',
            'font-weight:700',
            'color:#fff',
            'background:' + variant.accent,
            'margin-top:.1rem',
        ].join(';');

        var body = document.createElement('div');
        body.style.cssText = 'flex:1 1 auto;min-width:0;white-space:pre-line;word-break:break-word;';
        body.textContent = text;

        var close = document.createElement('button');
        close.type = 'button';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.innerHTML = '&times;';
        close.style.cssText = [
            'flex:0 0 auto',
            'border:0',
            'background:transparent',
            'color:inherit',
            'opacity:.55',
            'cursor:pointer',
            'font-size:1.1rem',
            'line-height:1',
            'padding:0 .15rem',
        ].join(';');
        close.addEventListener('mouseenter', function () { close.style.opacity = '1'; });
        close.addEventListener('mouseleave', function () { close.style.opacity = '.55'; });
        close.addEventListener('click', function () { remove(el); });

        el.appendChild(icon);
        el.appendChild(body);
        el.appendChild(close);
        wrap.appendChild(el);

        // Animasi masuk
        window.requestAnimationFrame(function () {
            el.style.opacity = '1';
            el.style.transform = 'translateX(0)';
        });

        // Auto-dismiss; dihentikan saat kursor berada di atas toast.
        var timer = null;

        function startTimer() {
            if (duration <= 0) return;
            timer = window.setTimeout(function () { remove(el); }, duration);
        }

        function stopTimer() {
            if (timer) {
                window.clearTimeout(timer);
                timer = null;
            }
        }

        el.addEventListener('mouseenter', stopTimer);
        el.addEventListener('mouseleave', startTimer);

        startTimer();

        return el;
    }

    window.Toast = {
        success: function (message, options) { return show('success', message, options); },
        error: function (message, options) { return show('error', message, options); },
        warning: function (message, options) { return show('warning', message, options); },
        info: function (message, options) { return show('info', message, options); },
        show: show,
    };
})();
