{{-- QRious: render QR ke canvas lalu ambil PNG data URL (disimpan ke input signature_*). --}}
<script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
<script>
(function () {
    function byId(id) { return document.getElementById(id); }

    function setStatus(role, text, tone) {
        var el = document.querySelector('[data-qr-status="' + role + '"]');
        if (!el) return;
        el.textContent = text;
        el.className = 'inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold ' + (
            tone === 'ok' ? 'bg-emerald-100 text-emerald-700' :
            tone === 'warn' ? 'bg-amber-100 text-amber-700' :
            'bg-gray-100 text-gray-500'
        );
    }

    function showError(role, message) {
        var el = byId('qr_error_' + role);
        if (!el) return;
        el.textContent = message || '';
        el.classList.toggle('hidden', !message);
    }

    function setPreview(role, dataUrl) {
        var img = byId('qr_preview_' + role);
        var ph = byId('qr_placeholder_' + role);
        var input = byId('signature_' + role);
        if (input) input.value = dataUrl || '';
        if (img) {
            if (dataUrl) {
                img.src = dataUrl;
                img.classList.remove('hidden');
            } else {
                img.removeAttribute('src');
                img.classList.add('hidden');
            }
        }
        if (ph) ph.classList.toggle('hidden', !!dataUrl);
        setStatus(role, dataUrl ? 'Siap' : 'Belum ada', dataUrl ? 'ok' : null);
    }

    function getNip(role) {
        var src = byId(role + '_nip_source');
        return src ? String(src.value || '').trim() : '';
    }

    function generate(role) {
        showError(role, '');
        var nip = getNip(role);
        if (!nip) {
            showError(role, 'NIP tidak tersedia. Pastikan PIC memiliki NIP.');
            setStatus(role, 'NIP kosong', 'warn');
            return;
        }
        if (typeof QRious === 'undefined') {
            showError(role, 'Library QR belum termuat. Muat ulang halaman.');
            return;
        }

        // Render QR ke canvas sementara lalu ambil PNG data URL.
        var qr = new QRious({
            value: nip,
            size: 256,
            level: 'H',
            background: '#ffffff',
            foreground: '#111827'
        });

        var dataUrl = qr.toDataURL('image/png');
        setPreview(role, dataUrl);
    }

    function clear(role) {
        showError(role, '');
        setPreview(role, '');
        var existing = document.querySelector('[data-qr-existing="' + role + '"]');
        if (existing) existing.removeAttribute('data-qr-existing');
        setStatus(role, 'Belum ada', null);
    }

    // Tombol generate/clear
    document.addEventListener('click', function (e) {
        var gen = e.target.closest('[data-qr-generate]');
        if (gen) {
            e.preventDefault();
            generate(gen.getAttribute('data-qr-generate'));
        }
        var clr = e.target.closest('[data-qr-clear]');
        if (clr) {
            e.preventDefault();
            clear(clr.getAttribute('data-qr-clear'));
        }
    });

    // Saat PIC Baru dipilih (x-searchable-select), ambil NIP dari option.
    document.addEventListener('change', function (event) {
        if (!event.target || event.target.id !== 'to_user_id') return;
        var selected = (event.detail && event.detail.option) ? event.detail.option : {};

        var nip = selected.nip || '';
        var name = selected.name || selected.label || '-';

        var nipSource = byId('pic_baru_nip_source');
        if (nipSource) nipSource.value = nip;

        var nipText = byId('pic_baru_nip_text');
        if (nipText) nipText.textContent = nip || '-';

        var nipDisplay = byId('pic_baru_display_nip');
        if (nipDisplay) nipDisplay.textContent = nip ? '(' + nip + ')' : '';

        var nameLabel = byId('to_user_display');
        if (nameLabel) nameLabel.textContent = name;

        var checkboxHint = byId('ttd_pic_baru_name');
        if (checkboxHint) checkboxHint.textContent = name;

        // Reset QR lama karena PIC berubah.
        clear('pic_baru');
        showError('pic_baru', '');
        var baruChecked = byId('ttd_pic_baru') ? byId('ttd_pic_baru').checked : false;
        if (baruChecked && nip) generate('pic_baru');
    });

    // Saat Petugas dipilih, ambil NIP dari option.
    document.addEventListener('change', function (event) {
        if (!event.target || event.target.id !== 'petugas_user_id') return;
        var selected = (event.detail && event.detail.option) ? event.detail.option : {};
        var nip = selected.nip || '';
        var name = selected.name || selected.label || '-';
        var nipSource = byId('petugas_nip_source');
        if (nipSource) nipSource.value = nip;
        var nipText = byId('petugas_nip_text');
        if (nipText) nipText.textContent = nip || '-';
        var nipDisplay = byId('petugas_display_nip');
        if (nipDisplay) nipDisplay.textContent = nip ? '(' + nip + ')' : '';
        var nameLabel = byId('petugas_display_name');
        if (nameLabel) nameLabel.textContent = name;
        var checkboxHint = byId('ttd_petugas_name');
        if (checkboxHint) checkboxHint.textContent = name;
        clear('petugas');
        showError('petugas', '');
        var petugasChecked = byId('ttd_petugas') ? byId('ttd_petugas').checked : false;
        if (petugasChecked && nip) generate('petugas');
    });

    // Validasi: minimal satu checkbox dicentang + QR terisi jika dicentang.
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('handover-form') || document.getElementById('handover-edit-form');
        if (!form) return;

        var lama = byId('ttd_pic_lama');
        var baru = byId('ttd_pic_baru');
        var petugas = byId('ttd_petugas');
        var gateError = byId('ttd-gate-error');

        function updateSignerState(role, enabled) {
            var wrap = document.querySelector('[data-qr-signer="' + role + '"]');
            if (!wrap) return;
            wrap.style.opacity = enabled ? '1' : '0.55';
            wrap.querySelectorAll('button').forEach(function (btn) {
                if (btn.getAttribute('data-qr-clear')) return; // clear tetap boleh
                btn.disabled = !enabled;
            });
            if (!enabled) {
                // kosongkan bila tidak dicentang
                clear(role);
            }
        }

        function ensureGenerated(role, checked) {
            if (!checked) return;
            var input = byId('signature_' + role);
            var hasValue = input && input.value;
            var hasExisting = !!document.querySelector('[data-qr-existing="' + role + '"]');
            var hasNip = !!getNip(role);
            if (!hasValue && !hasExisting && hasNip) {
                generate(role);
            }
        }

        function sync() {
            var lamaChecked = lama ? lama.checked : false;
            var baruChecked = baru ? baru.checked : false;
            var petugasChecked = petugas ? petugas.checked : false;
            updateSignerState('pic_lama', lamaChecked);
            updateSignerState('pic_baru', baruChecked);
            updateSignerState('petugas', petugasChecked);
            if (gateError && (lamaChecked || baruChecked || petugasChecked)) gateError.classList.add('hidden');
            ensureGenerated('pic_lama', lamaChecked);
            ensureGenerated('pic_baru', baruChecked);
            ensureGenerated('petugas', petugasChecked);
        }

        if (lama) lama.addEventListener('change', sync);
        if (baru) baru.addEventListener('change', sync);
        if (petugas) petugas.addEventListener('change', sync);
        sync();

        form.addEventListener('submit', function (event) {
            var lamaChecked = lama ? lama.checked : false;
            var baruChecked = baru ? baru.checked : false;
            var petugasChecked = petugas ? petugas.checked : false;

            // Jika blok input tanda tangan disembunyikan/dihapus, jangan blokir submit.
            var hasSignatureInputs = !!(byId('signature_pic_lama') || byId('signature_pic_baru') || byId('signature_petugas'));
            if (!hasSignatureInputs) return;

            if (!lamaChecked && !baruChecked && !petugasChecked) {
                event.preventDefault();
                if (gateError) gateError.classList.remove('hidden');
                var sec = byId('ttd-section'); if (sec) sec.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            var ok = true;
            [
                { role: 'pic_lama', checked: lamaChecked, label: 'PIC lama' },
                { role: 'pic_baru', checked: baruChecked, label: 'PIC baru' },
                { role: 'petugas', checked: petugasChecked, label: 'petugas' }
            ].forEach(function (item) {
                if (!item.checked) return;
                var input = byId('signature_' + item.role);
                if (!input) return;
                var hasValue = input && input.value;
                var hasExisting = !!document.querySelector('[data-qr-existing="' + item.role + '"]');
                if (!hasValue && !hasExisting) {
                    showError(item.role, 'TTD ' + item.label + ' dicentang, tetapi QR belum dibuat.');
                    ok = false;
                }
            });
            if (!ok) {
                event.preventDefault();
                var sec2 = byId('ttd-section'); if (sec2) sec2.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });
})();
</script>
