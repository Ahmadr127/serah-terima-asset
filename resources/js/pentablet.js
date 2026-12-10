/**
 * Pen tablet / tanda tangan (reusable).
 *
 * Markup disediakan oleh komponen Blade `x-pentablet`. Script ini
 * menginisialisasi semua instance `[data-pentablet]` pada halaman, sehingga
 * komponen bisa dipakai lebih dari sekali tanpa ID/JS yang bentrok.
 */
function initPenTablet(root) {
    const canvas = root.querySelector('[data-pentablet-canvas]');
    const hidden = root.querySelector('[data-pentablet-input]');
    const modal = root.querySelector('[data-pentablet-modal]');
    const openBtn = root.querySelector('[data-pentablet-open]');
    const clearBtn = root.querySelector('[data-pentablet-clear]');
    const modalClearBtn = root.querySelector('[data-pentablet-modal-clear]');
    const saveBtn = root.querySelector('[data-pentablet-save]');
    const preview = root.querySelector('[data-pentablet-preview]');
    const previewWrap = root.querySelector('[data-pentablet-preview-wrap]');
    const statusText = root.querySelector('[data-pentablet-status]');
    const openLabel = root.querySelector('[data-pentablet-open-label]');
    const errorBox = root.querySelector('[data-pentablet-error]');
    const modalError = root.querySelector('[data-pentablet-modal-error]');
    const backdrop = root.querySelector('[data-pentablet-backdrop]');
    const form = root.closest('form');

    // Checkbox opsional yang mengaktifkan TTD ini (mis. "TTD PIC Lama").
    const gateId = root.dataset.pentabletGate || '';
    const gate = gateId ? document.getElementById(gateId) : null;

    if (!canvas || !hidden) return;

    // Disabled karena halaman (mis. aset belum dipilih), terpisah dari gate.
    const baseDisabled = canvas.dataset.disabled === '1';

    const ctx = canvas.getContext('2d');
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111827';

    let drawing = false;
    let dirty = false;
    let signatureLoadToken = 0;

    function setModalError(visible) {
        if (modalError) modalError.classList.toggle('hidden', !visible);
    }

    function showSavedSignature(dataUrl) {
        const hasSignature = typeof dataUrl === 'string' && dataUrl !== '';

        dirty = hasSignature;
        if (preview) preview.src = hasSignature ? dataUrl : '';
        if (previewWrap) {
            previewWrap.classList.toggle('hidden', !hasSignature);
            previewWrap.classList.toggle('flex', hasSignature);
        }
        if (statusText) {
            statusText.textContent = hasSignature ? '— sudah ditandatangani.' : '— belum ditandatangani.';
        }
        if (openLabel) openLabel.textContent = hasSignature ? 'Perbarui TTD' : 'Tanda Tangan';
        hidden.value = hasSignature ? dataUrl : '';
    }

    function drawSignature(dataUrl) {
        const token = ++signatureLoadToken;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        dirty = typeof dataUrl === 'string' && dataUrl !== '';

        if (!dirty) return;

        const img = new Image();
        img.onload = function () {
            // Jangan menimpa goresan baru bila gambar lama selesai dimuat belakangan.
            if (token !== signatureLoadToken) return;

            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        };
        img.src = dataUrl;
    }

    function clearCanvas() {
        ++signatureLoadToken;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        dirty = false;
    }

    /** Apakah TTD ini sedang dimatikan oleh checkbox gate-nya. */
    function gatedOff() {
        return gate !== null && ! gate.checked;
    }

    /**
     * Sinkronkan status aktif TTD dengan checkbox.
     *
     * Saat checkbox tidak dicentang: kanvas dinonaktifkan dan isian TTD
     * dikosongkan, sehingga server tidak menerima tanda tangan yang tidak
     * dipilih pengguna.
     */
    function syncGate() {
        const off = gatedOff();

        canvas.dataset.disabled = (baseDisabled || off) ? '1' : '0';
        if (openBtn) openBtn.disabled = baseDisabled || off;
        if (clearBtn) clearBtn.disabled = baseDisabled || off;

        root.classList.toggle('opacity-60', off);
        root.classList.toggle('pointer-events-none', off);

        if (off) {
            clearCanvas();
            showSavedSignature('');
            if (errorBox) errorBox.classList.add('hidden');
            setModalError(false);
            closeModal();
        }
    }

    if (gate) {
        gate.addEventListener('change', syncGate);
        syncGate();
    }

    function openModal() {
        if (!modal || canvas.dataset.disabled === '1') return;

        modal.classList.remove('hidden');
        modal.removeAttribute('inert');
        document.body.classList.add('overflow-hidden');
        setModalError(false);

        // Fokus dipindah ke dalam dialog agar pengguna keyboard/screen reader
        // langsung berada di konteks yang benar.
        window.requestAnimationFrame(function () {
            (modal.querySelector('[data-pentablet-save]') || canvas).focus({ preventScroll: true });
        });
    }

    function closeModal() {
        if (!modal) return;

        // Jika fokus masih di dalam modal, kembalikan ke tombol pemicu SEBELUM
        // elemen disembunyikan agar fokus tidak "hilang" di elemen tersembunyi.
        if (modal.contains(document.activeElement)) {
            (openBtn || canvas).focus({ preventScroll: true });
        }

        modal.classList.add('hidden');
        modal.setAttribute('inert', '');
        document.body.classList.remove('overflow-hidden');
    }

    function cancelModal() {
        drawSignature(hidden.value);
        setModalError(false);
        closeModal();
    }

    // Pulihkan TTD bila form dikembalikan karena error validasi server.
    showSavedSignature(hidden.value);
    drawSignature(hidden.value);

    function pointFrom(event) {
        const rect = canvas.getBoundingClientRect();

        return {
            x: (event.clientX - rect.left) * (canvas.width / rect.width),
            y: (event.clientY - rect.top) * (canvas.height / rect.height),
        };
    }

    canvas.addEventListener('pointerdown', function (event) {
        if (canvas.dataset.disabled === '1') return;
        ++signatureLoadToken;
        event.preventDefault();
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        const p = pointFrom(event);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
        // Titik tunggal tetap terlihat.
        ctx.lineTo(p.x + 0.1, p.y + 0.1);
        ctx.stroke();
        dirty = true;
        if (errorBox) errorBox.classList.add('hidden');
        setModalError(false);
    });

    canvas.addEventListener('pointermove', function (event) {
        if (!drawing) return;
        event.preventDefault();
        const p = pointFrom(event);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    });

    function endStroke(event) {
        if (!drawing) return;
        drawing = false;
        if (event && event.pointerId !== undefined && canvas.hasPointerCapture(event.pointerId)) {
            canvas.releasePointerCapture(event.pointerId);
        }
    }

    canvas.addEventListener('pointerup', endStroke);
    canvas.addEventListener('pointercancel', endStroke);
    canvas.addEventListener('pointerleave', endStroke);

    openBtn?.addEventListener('click', openModal);

    root.querySelectorAll('[data-pentablet-close]').forEach(function (el) {
        el.addEventListener('click', cancelModal);
    });

    backdrop?.addEventListener('click', function (event) {
        if (event.target === backdrop) cancelModal();
    });

    modalClearBtn?.addEventListener('click', function () {
        clearCanvas();
        setModalError(false);
    });

    saveBtn?.addEventListener('click', function () {
        if (!dirty) {
            setModalError(true);
            return;
        }

        const dataUrl = canvas.toDataURL('image/png');
        showSavedSignature(dataUrl);
        if (errorBox) errorBox.classList.add('hidden');
        setModalError(false);
        closeModal();
    });

    clearBtn?.addEventListener('click', function () {
        clearCanvas();
        showSavedSignature('');
        if (errorBox) errorBox.classList.add('hidden');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            cancelModal();
        }
    });

    // Registrasi validasi per-form agar dua TTD tidak saling menimpa:
    // hanya instance pertama yang kosong yang dibuka.
    if (form && root.dataset.pentabletRequired === '1') {
        if (! form._pentabletChecks) {
            form._pentabletChecks = [];

            form.addEventListener('submit', function (event) {
                const firstEmpty = form._pentabletChecks.find(function (check) {
                    return ! check();
                });

                if (! firstEmpty) return;

                event.preventDefault();
                firstEmpty.open();
            });
        }

        form._pentabletChecks.push(function () {
            if (gatedOff() || hidden.value !== '') return true;

            if (errorBox) errorBox.classList.remove('hidden');

            return false;
        });

        form._pentabletChecks[form._pentabletChecks.length - 1].open = function () {
            if (errorBox) errorBox.classList.remove('hidden');
            openModal();
        };
    }
}

function bootPenTablets() {
    document.querySelectorAll('[data-pentablet]').forEach(initPenTablet);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPenTablets);
} else {
    bootPenTablets();
}
