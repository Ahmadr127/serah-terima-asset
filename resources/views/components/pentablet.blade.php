@props([
    'name' => 'signature_data',
    'id' => null,
    'value' => null,
    'title' => 'Tanda Tangan',
    'disabled' => false,
    'required' => true,
    // ID checkbox yang mengaktifkan TTD ini. Bila checkbox tidak dicentang,
    // TTD tidak wajib diisi dan nilainya dikosongkan.
    'gate' => null,
])

@php
    $uid = $id ?: 'pentablet-'.Str::slug($name);
    $inputId = $uid.'-input';
    $canvasId = $uid.'-canvas';
    $modalTitleId = $uid.'-modal-title';
@endphp

{{-- Komponen pen tablet: panel ringkas + popup kanvas tanda tangan. --}}
<div data-pentablet data-pentablet-required="{{ $required ? '1' : '0' }}" data-pentablet-gate="{{ $gate }}">
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" value="{{ $value }}" data-pentablet-input>

    <div class="rounded-lg border border-gray-200">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-gray-50">
            <div class="min-w-0">
                <h6 class="font-bold text-sp-navy">
                    <i class="bi bi-pen"></i> {{ $title }}
                </h6>
                <p class="text-xs text-gray-500 mt-0.5">
                    @isset($description)
                        {{ $description }}
                    @endisset
                    <span data-pentablet-status>— belum ditandatangani.</span>
                </p>
                <p data-pentablet-error class="hidden mt-1 text-xs font-semibold text-red-600">
                    <i class="bi bi-exclamation-circle"></i> Tanda tangan belum diisi.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <div data-pentablet-preview-wrap class="hidden h-14 w-28 items-center justify-center overflow-hidden rounded-md border border-gray-200 bg-white">
                    <img data-pentablet-preview src="" alt="Pratinjau tanda tangan" class="max-h-full max-w-full object-contain">
                </div>
                <button type="button" data-pentablet-open
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark disabled:opacity-50"
                        {{ $disabled ? 'disabled' : '' }}>
                    <i class="bi bi-vector-pen"></i> <span data-pentablet-open-label>Tanda Tangan</span>
                </button>
                <button type="button" data-pentablet-clear
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 disabled:opacity-50"
                        {{ $disabled ? 'disabled' : '' }}>
                    <i class="bi bi-eraser"></i> Hapus
                </button>
            </div>
        </div>
    </div>

    {{-- Popup pen tablet --}}
    {{-- Memakai `inert` (bukan aria-hidden) saat tertutup: elemen inert tidak
         bisa difokus dan otomatis tersembunyi dari assistive technology,
         sehingga tidak memicu peringatan "aria-hidden on focused element". --}}
    <div data-pentablet-modal class="fixed inset-0 z-50 hidden" inert>
        <div data-pentablet-backdrop class="flex min-h-full items-center justify-center bg-gray-900/60 p-4">
            <div class="w-full max-w-3xl overflow-hidden rounded-xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="{{ $modalTitleId }}">
                <div class="flex items-start justify-between gap-3 border-b border-gray-200 px-4 py-3">
                    <div>
                        <h6 id="{{ $modalTitleId }}" class="font-bold text-sp-navy">
                            <i class="bi bi-vector-pen"></i> {{ $title }}
                        </h6>
                        <p class="text-xs text-gray-500 mt-0.5">Gunakan layar sentuh atau mouse pada area kanvas di bawah.</p>
                    </div>
                    <button type="button" class="p-1.5 text-gray-400 hover:text-gray-700" data-pentablet-close aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="p-4">
                    <div class="rounded-md border-2 border-dashed border-gray-300 bg-white">
                        <canvas id="{{ $canvasId }}" data-pentablet-canvas width="1200" height="400"
                                class="block w-full h-auto touch-none cursor-crosshair rounded-md"
                                data-disabled="{{ $disabled ? '1' : '0' }}"
                                tabindex="0"
                                aria-label="Area tanda tangan {{ $title }}"
                                style="touch-action: none;"></canvas>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
                        <p class="text-xs text-gray-500">Tanda tangan disimpan sebagai berkas PNG dan ditautkan ke dokumen.</p>
                        <p data-pentablet-modal-error class="hidden text-xs font-semibold text-red-600">
                            <i class="bi bi-exclamation-circle"></i> Silakan tanda tangan terlebih dahulu.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 bg-gray-50 px-4 py-3">
                    <button type="button" data-pentablet-modal-clear
                            class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                        <i class="bi bi-eraser"></i> Bersihkan
                    </button>
                    <button type="button" class="px-3 py-1.5 text-xs font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50" data-pentablet-close>
                        Batal
                    </button>
                    <button type="button" data-pentablet-save
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                        <i class="bi bi-check-lg"></i> Simpan Tanda Tangan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
