@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')
<div class="w-full space-y-4">
    <div>
        <a href="{{ route('roles.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <h1 class="text-xl font-bold text-gray-800 mt-1">Edit Role: {{ $role->display_name }}</h1>
        <p class="text-sm text-gray-500">Perubahan permission berlaku untuk semua pengguna dengan role ini.</p>
    </div>

    @if($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('roles.update', $role) }}" method="POST">
        @csrf
        @method('PUT')
        <x-card>
            <x-slot name="title">Data Role</x-slot>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="name" label="Nama Role" :value="$role->name" :required="true" />
                <x-input name="display_name" label="Display Name" :value="$role->display_name" :required="true" />
            </div>

            <div class="mb-3">
                <label for="description" class="block text-sm font-semibold text-sp-navy mb-1">Deskripsi</label>
                <textarea name="description" id="description" rows="3"
                          class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary transition-colors">{{ old('description', $role->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-3">
                <label for="is_active" class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
                <select name="is_active" id="is_active"
                        class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary transition-colors">
                    <option value="1" @selected((string) old('is_active', (int) $role->is_active) === '1')>Aktif</option>
                    <option value="0" @selected((string) old('is_active', (int) $role->is_active) === '0')>Tidak Aktif</option>
                </select>
                @error('is_active')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            @php
                $selectedPermissions = old('permissions', $role->permissions->pluck('id')->all());
            @endphp

            <div class="mt-5 pt-4 border-t border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-semibold text-sp-navy">Permission</label>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" onclick="document.querySelectorAll('input[name=\'permissions[]\']').forEach(c => c.checked = true)"
                                class="px-2 py-1 font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Pilih semua</button>
                        <button type="button" onclick="document.querySelectorAll('input[name=\'permissions[]\']').forEach(c => c.checked = false)"
                                class="px-2 py-1 font-semibold text-gray-600 border border-gray-300 rounded hover:bg-gray-50">Kosongkan</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @forelse($permissions as $permission)
                        <label class="flex items-start gap-2 px-3 py-2 border border-gray-200 rounded-md hover:bg-gray-50 cursor-pointer">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                   @checked(in_array($permission->id, $selectedPermissions))
                                   class="mt-0.5 rounded border-gray-300 text-sp-primary focus:ring-sp-primary/30">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-800">{{ $permission->display_name }}</span>
                                <span class="block text-xs font-mono text-gray-500">{{ $permission->name }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada permission. Jalankan seeder permission terlebih dahulu.</p>
                    @endforelse
                </div>
                @error('permissions')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <x-slot name="footer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-500">
                        <i class="bi bi-people-fill"></i> {{ $role->users()->count() }} pengguna memakai role ini
                    </span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('roles.index') }}"
                           class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                            <i class="bi bi-floppy"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </x-slot>
        </x-card>
    </form>
</div>
@endsection
