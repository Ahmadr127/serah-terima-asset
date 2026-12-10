@props([
    'name',
    'options' => [],
    'selected' => '',
    'placeholder' => '-- Pilih --',
    'required' => false,
    'disabled' => false,
    'id' => null,
    'label' => null,
    'error' => null,
    // Pencarian remote (opsional). Bila diisi, opsi diambil dari URL ini
    // dengan query `?q=...` dan respons JSON `{ data: [{value,label,...}] }`.
    'remote' => null,
    'minChars' => 2,
    // Label awal saat opsi tidak ada di daftar (mis. hasil remote yang belum dimuat).
    'selectedLabel' => null,
    'hint' => null,
])

@php
    $id = $id ?? $name;
    $error = $error ?? ($name ? $errors->first($name) : null);

    // Normalisasi opsi: menerima array/Collection berisi ['value' => ..., 'label' => ...]
    // maupun model/objek dengan atribut id/name. Field tambahan (mis. data unit)
    // tetap dipertahankan agar bisa dibaca dari event `change`.
    $normalizedOptions = collect($options)->map(function ($option) {
        $option = (array) $option;

        return array_merge($option, [
            'value' => (string) ($option['value'] ?? $option['id'] ?? ''),
            'label' => (string) ($option['label'] ?? $option['name'] ?? ''),
        ]);
    })->values()->all();
@endphp

<div {{ $attributes->class($attributes->has('class') ? [] : ['mb-3']) }}>
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-semibold text-sp-navy mb-1">
            {{ $label }}@if($required)<span class="text-red-500"> *</span>@endif
        </label>
    @endif

    <div x-data="{
        open: false,
        search: '',
        loading: false,
        timer: null,
        value: @js((string) $selected),
        label: @js((string) ($selectedLabel ?? '')),
        placeholder: @js($placeholder),
        options: @js($normalizedOptions),
        remote: @js($remote),
        minChars: @js((int) $minChars),
        get filtered() {
            if (this.remote) return this.options;
            if (!this.search) return this.options;
            const q = this.search.toLowerCase();
            return this.options.filter(o => String(o.label ?? '').toLowerCase().includes(q));
        },
        init() {
            const found = this.options.find(o => String(o.value) === String(this.value));
            this.label = found ? found.label : (this.label || '');
            this.$nextTick(() => {
                const el = this.$refs.hidden;
                if (el && this.value !== '') {
                    el.dispatchEvent(new CustomEvent('change', { bubbles: true, detail: { value: this.value, option: found } }));
                }
            });
        },
        onSearchInput() {
            this.open = true;
            if (!this.remote) return;

            const q = this.search.trim();
            clearTimeout(this.timer);

            if (q.length < this.minChars) {
                this.options = [];
                this.loading = false;
                return;
            }

            this.loading = true;
            this.timer = setTimeout(() => this.fetchOptions(q), 250);
        },
        async fetchOptions(q) {
            try {
                const separator = this.remote.includes('?') ? '&' : '?';
                const res = await fetch(this.remote + separator + 'q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const json = await res.json();
                this.options = Array.isArray(json.data) ? json.data : [];
            } catch (e) {
                this.options = [];
            } finally {
                this.loading = false;
            }
        },
        select(o) {
            this.value = o.value;
            this.label = o.label;
            this.open = false;
            this.search = '';
            this.$nextTick(() => {
                const el = this.$refs.hidden;
                if (el) {
                    el.dispatchEvent(new CustomEvent('change', { bubbles: true, detail: { value: o.value, option: o } }));
                }
            });
        }
    }" class="relative" @click.outside="open = false">
        <input type="hidden" name="{{ $name }}" id="{{ $id }}" :value="value"
               @if($required) required @endif
               @disabled($disabled)
               x-ref="hidden">

        <button type="button"
                @disabled($disabled)
                @click="open = !open; if (open && remote) onSearchInput()"
                @class([
                    'w-full text-sm px-3 py-2 border rounded-md outline-none transition-colors bg-white text-left flex items-center justify-between gap-2',
                    'border-red-400 focus:ring-2 focus:ring-red-100 focus:border-red-400' => $error,
                    'border-gray-300 focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary' => ! $error,
                    'disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed' => $disabled,
                ])>
            <span class="truncate" x-text="label || placeholder" :class="label ? '' : 'text-gray-400'"></span>
            <svg class="w-3 h-3 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div x-show="open" x-cloak x-transition
             class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-md shadow-lg max-h-64 overflow-auto">
            <div class="p-2 border-b border-gray-100">
                <input type="text" x-model="search" @input="onSearchInput()"
                       placeholder="{{ $remote ? 'Ketik minimal '.$minChars.' karakter...' : 'Cari...' }}"
                       class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md outline-none focus:border-sp-primary focus:ring-2 focus:ring-sp-primary/20"
                       @click.stop>
            </div>
            <div class="py-1">
                <template x-for="o in filtered" :key="o.value">
                    <div class="px-3 py-1.5 text-sm cursor-pointer"
                         :class="String(o.value) === String(value) ? 'bg-sp-primary/10 font-semibold text-sp-primary' : 'hover:bg-gray-50'"
                         @click="select(o)" x-text="o.label"></div>
                </template>

                <div x-show="loading" class="px-3 py-2 text-xs text-gray-400">
                    <i class="bi bi-arrow-repeat"></i> Mencari...
                </div>
                <div x-show="!loading && filtered.length === 0" class="px-3 py-2 text-xs text-gray-400">
                    {{ $remote ? 'Ketik untuk mencari data.' : 'Tidak ada hasil' }}
                </div>
            </div>
        </div>
    </div>

    @if($error)
        <p class="mt-1 text-xs text-red-500">{{ $error }}</p>
    @elseif($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
</div>
