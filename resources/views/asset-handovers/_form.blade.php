@php
    $isEdit = isset($handover) && is_array($handover);
    $h = $isEdit ? $handover : [];
    $from = $isEdit ? ($h['from'] ?? []) : [];
    $to = $isEdit ? ($h['to'] ?? []) : [];

    $picLamaName = $isEdit
        ? (data_get($from, 'nama') ?: ($asset?->pic_name ?: 'PIC Lama'))
        : ($asset?->pic_name ?: 'PIC Lama');
    $picLamaNip = $isEdit
        ? (data_get($from, 'nip') ?: ($asset?->pic_nip ?? null))
        : ($asset?->pic_nip ?? null);

    $picBaruName = $isEdit ? (data_get($to, 'nama') ?: 'PIC Baru') : 'PIC Baru';
    $picBaruNip = $isEdit ? (data_get($to, 'nip') ?: null) : null;

    $sigLama = $signatures[\App\Models\HandoverSignature::ROLE_GIVER] ?? null;
    $sigBaru = $signatures[\App\Models\HandoverSignature::ROLE_RECEIVER] ?? null;
@endphp

<div class="rounded-lg border border-gray-200" id="ttd-section"
     data-asset-ready="{{ !empty($asset) || $isEdit ? '1' : '0' }}">
    <div class="border-b border-gray-100 px-4 py-3">
        <h6 class="font-bold text-sp-navy"><i class="bi bi-qr-code"></i> Tanda Tangan Digital (QR)</h6>
        <p class="text-xs text-gray-500 mt-0.5">
            Tanda tangan dibuat otomatis sebagai QR Code dari NIP penandatangan. Centang pihak yang menandatangani; QR akan dibuat saat nama/NIP tersedia.
        </p>
    </div>

    @php
        $sigPetugas = $signatures[\App\Models\HandoverSignature::ROLE_OFFICER] ?? null;
        $petugasName = $isEdit ? ($officer?->name ?? 'Petugas') : (auth()->user()?->name ?? 'Petugas');
        $petugasNip = $isEdit ? ($officer?->nip ?? null) : (auth()->user()?->nip ?? null);
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 px-4 py-3 border-b border-gray-100">
        <label class="flex items-start gap-2 rounded-md border border-gray-200 px-3 py-2 cursor-pointer hover:bg-gray-50 {{ (!$asset && !$isEdit) ? 'opacity-60' : '' }}">
            <input type="checkbox" name="ttd_pic_lama" id="ttd_pic_lama" value="1"
                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30"
                   @checked(old('ttd_pic_lama', $isEdit ? (bool) $sigLama : false))
                   {{ (!$asset && !$isEdit) ? 'disabled' : '' }}>
            <span class="min-w-0">
                <span class="block text-sm font-semibold text-gray-800">TTD PIC Lama</span>
                <span class="block text-xs text-gray-500 truncate" id="ttd_pic_lama_name">{{ $picLamaName }}</span>
            </span>
        </label>

        <label class="flex items-start gap-2 rounded-md border border-gray-200 px-3 py-2 cursor-pointer hover:bg-gray-50 {{ (!$asset && !$isEdit) ? 'opacity-60' : '' }}">
            <input type="checkbox" name="ttd_pic_baru" id="ttd_pic_baru" value="1"
                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30"
                   @checked(old('ttd_pic_baru', $isEdit ? (bool) $sigBaru : true))
                   {{ (!$asset && !$isEdit) ? 'disabled' : '' }}>
            <span class="min-w-0">
                <span class="block text-sm font-semibold text-gray-800">TTD PIC Baru</span>
                <span class="block text-xs text-gray-500 truncate" id="ttd_pic_baru_name">{{ $picBaruName !== 'PIC Baru' ? $picBaruName : 'PIC Baru yang dipilih di atas' }}</span>
            </span>
        </label>

        <label class="flex items-start gap-2 rounded-md border border-gray-200 px-3 py-2 cursor-pointer hover:bg-gray-50 {{ (!$asset && !$isEdit) ? 'opacity-60' : '' }}">
            <input type="checkbox" name="ttd_petugas" id="ttd_petugas" value="1"
                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30"
                   @checked(old('ttd_petugas', $isEdit ? (bool) $sigPetugas : true))
                   {{ (!$asset && !$isEdit) ? 'disabled' : '' }}>
            <span class="min-w-0">
                <span class="block text-sm font-semibold text-gray-800">TTD Petugas</span>
                <span class="block text-xs text-gray-500 truncate" id="ttd_petugas_name">{{ $petugasName }}</span>
            </span>
        </label>
    </div>

    {{-- Hidden signature inputs (auto QR, no manual UI) --}}
    <div class="hidden" aria-hidden="true">
        <input type="hidden" name="signature_pic_lama" id="signature_pic_lama" value="{{ old('signature_pic_lama') }}">
        <input type="hidden" id="pic_lama_nip_source" value="{{ $picLamaNip ?? '' }}">
        <input type="hidden" name="signature_pic_baru" id="signature_pic_baru" value="{{ old('signature_pic_baru') }}">
        <input type="hidden" id="pic_baru_nip_source" value="{{ $picBaruNip ?? '' }}">
        <input type="hidden" name="signature_petugas" id="signature_petugas" value="{{ old('signature_petugas') }}">
        <input type="hidden" id="petugas_nip_source" value="{{ $petugasNip ?? '' }}">
        <span id="qr_preview_pic_lama"></span><span id="qr_placeholder_pic_lama"></span><span id="pic_lama_nip_text"></span><span id="pic_lama_display_nip"></span><span id="pic_lama_display_name"></span><span id="qr_error_pic_lama"></span>
        <span id="qr_preview_pic_baru"></span><span id="qr_placeholder_pic_baru"></span><span id="pic_baru_nip_text"></span><span id="pic_baru_display_nip"></span><span id="to_user_display"></span><span id="qr_error_pic_baru"></span>
        <span id="qr_preview_petugas"></span><span id="qr_placeholder_petugas"></span><span id="petugas_nip_text"></span><span id="petugas_display_nip"></span><span id="petugas_display_name"></span><span id="qr_error_petugas"></span>
        <span id="ttd-gate-error"></span>
    </div>

    {{-- <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-lg border border-gray-200 bg-white" data-qr-signer="pic_lama">
            <div class="px-4 py-3 border-b border-gray-100">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold text-gray-800">Tanda Tangan PIC Lama</div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            PIC Lama: <span class="font-semibold" id="pic_lama_display_name">{{ $picLamaName }}</span>
                            <span class="text-gray-400" id="pic_lama_display_nip">{{ $picLamaNip ? '('.$picLamaNip.')' : '' }}</span>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-500" data-qr-status="pic_lama">
                        {{ $sigLama ? 'Tersimpan' : 'Belum ada' }}
                    </span>
                </div>
            </div>
            <div class="p-4 space-y-3">
                <div class="flex items-center gap-4">
                    <div class="w-28 h-28 rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden flex-shrink-0">
                        <img id="qr_preview_pic_lama"
                             src="{{ old('signature_pic_lama') ?: ($sigLama ? route('asset-handovers.signature', ['handover' => $h['id'] ?? 0, 'role' => 'pic_lama']) : '') }}"
                             alt="QR TTD PIC Lama"
                             @if($sigLama) data-qr-existing="pic_lama" @endif
                             class="w-full h-full object-contain {{ (old('signature_pic_lama') || $sigLama) ? '' : 'hidden' }}">
                        <div id="qr_placeholder_pic_lama" class="text-[11px] text-gray-400 text-center px-2 {{ (old('signature_pic_lama') || $sigLama) ? 'hidden' : '' }}">
                            QR belum dibuat
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs text-gray-500">NIP (sumber QR)</div>
                        <div class="text-sm font-mono font-semibold text-gray-800 break-all" id="pic_lama_nip_text">{{ $picLamaNip ?: '-' }}</div>
                        <p class="text-[11px] text-gray-400 mt-2">QR berisi NIP PIC lama sebagai identitas tanda tangan digital.</p>
                    </div>
                </div>

                <input type="hidden" name="signature_pic_lama" id="signature_pic_lama" value="{{ old('signature_pic_lama') }}">
                <input type="hidden" id="pic_lama_nip_source" value="{{ $picLamaNip ?? '' }}">
<p class="hidden text-xs text-red-600" id="qr_error_pic_lama"></p>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white" data-qr-signer="pic_baru">
            <div class="px-4 py-3 border-b border-gray-100">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold text-gray-800">Tanda Tangan PIC Baru</div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            PIC Baru: <span class="font-semibold" id="to_user_display">{{ $picBaruName }}</span>
                            <span class="text-gray-400" id="pic_baru_display_nip">{{ $picBaruNip ? '('.$picBaruNip.')' : '' }}</span>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-500" data-qr-status="pic_baru">
                        {{ $sigBaru ? 'Tersimpan' : 'Belum ada' }}
                    </span>
                </div>
            </div>
            <div class="p-4 space-y-3">
                <div class="flex items-center gap-4">
                    <div class="w-28 h-28 rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden flex-shrink-0">
                        <img id="qr_preview_pic_baru"
                             src="{{ old('signature_pic_baru') ?: ($sigBaru ? route('asset-handovers.signature', ['handover' => $h['id'] ?? 0, 'role' => 'pic_baru']) : '') }}"
                             alt="QR TTD PIC Baru"
                             @if($sigBaru) data-qr-existing="pic_baru" @endif
                             class="w-full h-full object-contain {{ (old('signature_pic_baru') || $sigBaru) ? '' : 'hidden' }}">
                        <div id="qr_placeholder_pic_baru" class="text-[11px] text-gray-400 text-center px-2 {{ (old('signature_pic_baru') || $sigBaru) ? 'hidden' : '' }}">
                            QR belum dibuat
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs text-gray-500">NIP (sumber QR)</div>
                        <div class="text-sm font-mono font-semibold text-gray-800 break-all" id="pic_baru_nip_text">{{ $picBaruNip ?: '-' }}</div>
                        <p class="text-[11px] text-gray-400 mt-2">QR berisi NIP PIC baru sebagai identitas tanda tangan digital.</p>
                    </div>
                </div>

                <input type="hidden" name="signature_pic_baru" id="signature_pic_baru" value="{{ old('signature_pic_baru') }}">
                <input type="hidden" id="pic_baru_nip_source" value="{{ $picBaruNip ?? '' }}">
<p class="hidden text-xs text-red-600" id="qr_error_pic_baru"></p>
            </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white" data-qr-signer="petugas">
            <div class="px-4 py-3 border-b border-gray-100">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="text-sm font-semibold text-gray-800">Tanda Tangan Petugas</div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            Petugas: <span class="font-semibold" id="petugas_display_name">{{ $petugasName }}</span>
                            <span class="text-gray-400" id="petugas_display_nip">{{ $petugasNip ? '('.$petugasNip.')' : '' }}</span>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-500" data-qr-status="petugas">
                        {{ $sigPetugas ? 'Tersimpan' : 'Belum ada' }}
                    </span>
                </div>
            </div>
            <div class="p-4 space-y-3">
                <div class="flex items-center gap-4">
                    <div class="w-28 h-28 rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden flex-shrink-0">
                        <img id="qr_preview_petugas"
                             src="{{ old('signature_petugas') ?: ($sigPetugas ? route('asset-handovers.signature', ['handover' => $h['id'] ?? 0, 'role' => 'petugas']) : '') }}"
                             alt="QR TTD Petugas"
                             @if($sigPetugas) data-qr-existing="petugas" @endif
                             class="w-full h-full object-contain {{ (old('signature_petugas') || $sigPetugas) ? '' : 'hidden' }}">
                        <div id="qr_placeholder_petugas" class="text-[11px] text-gray-400 text-center px-2 {{ (old('signature_petugas') || $sigPetugas) ? 'hidden' : '' }}">
                            QR belum dibuat
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs text-gray-500">NIP (sumber QR)</div>
                        <div class="text-sm font-mono font-semibold text-gray-800 break-all" id="petugas_nip_text">{{ $petugasNip ?: '-' }}</div>
                        <p class="text-[11px] text-gray-400 mt-2">QR berisi NIP petugas sebagai identitas tanda tangan digital.</p>
                    </div>
                </div>

                <input type="hidden" name="signature_petugas" id="signature_petugas" value="{{ old('signature_petugas') }}">
                <input type="hidden" id="petugas_nip_source" value="{{ $petugasNip ?? '' }}">
<p class="hidden text-xs text-red-600" id="qr_error_petugas"></p>
            </div>
        </div>
    </div> --}}
{{-- 
    <p id="ttd-gate-error" class="hidden px-4 pb-4 text-xs font-semibold text-red-600">
        <i class="bi bi-exclamation-circle"></i> Centang minimal satu: TTD PIC Lama, PIC Baru, atau Petugas.
    </p> --}}
</div>
