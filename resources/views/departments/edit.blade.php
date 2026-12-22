@extends('layouts.app')

@section('title', 'Edit Departemen')

@section('content')
<div class="w-full">
    <x-card>
        <x-slot name="title">Edit Departemen: {{ $department->name }}</x-slot>
        <x-slot name="subtitle">Dipakai {{ $department->users_count ?? 0 }} pengguna.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('departments.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ route('departments.update', $department) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4">
                <div>
                    <x-input name="code" label="Kode" :value="old('code', $department->code)" placeholder="mis. KEU" />
                    <p class="text-xs text-gray-500 -mt-2">Opsional. Huruf besar, unik.</p>
                </div>
                <div>
                    <x-input name="name" label="Nama" :value="old('name', $department->name)" required />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Aktif</label>
                    <select name="is_active" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white">
                        <option value="1" @selected((string) old('is_active', (int) $department->is_active) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', (int) $department->is_active) === '0')>Non-Aktif</option>
                    </select>
                    @error('is_active')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <a href="{{ route('departments.index') }}" class="inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                        <i class="bi bi-check-lg"></i> Simpan
                    </button>
                </div>
            </div>
        </form>
    </x-card>
</div>
@endsection
