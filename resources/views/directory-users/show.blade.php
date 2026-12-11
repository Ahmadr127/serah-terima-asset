@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
<div class="w-full space-y-4">
    <div>
        <a href="{{ route('directory-users.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <div class="flex flex-wrap items-start justify-between gap-2 mt-1">
            <div>
                <h1 class="text-xl font-bold text-gray-800">Detail Pengguna</h1>
                <p class="text-sm text-gray-500">Sumber: <code>db_user.users</code> · ID {{ $user->id }}</p>
            </div>
            @if(auth()->user()->hasPermission('manage_users'))
                <div class="flex items-center gap-2">
                    <a href="{{ route('directory-users.edit', $user->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                    <form action="{{ route('directory-users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus pengguna ini dari db_user?')">
                        @csrf
                        @method('DELETE')
                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-red-600 border border-red-200 rounded-md bg-white hover:bg-red-50">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <x-card>
        <x-slot name="title">Identitas</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div class="md:col-span-2"><div class="text-xs text-gray-500">Nama Lengkap</div><div class="font-semibold">{{ $user->nama_lengkap ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">NIP</div><div>{{ $user->nip ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Username</div><div class="font-mono">{{ $user->username ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Email</div><div>{{ $user->email ?? '—' }}</div></div>
            <div><div class="text-xs text-gray-500">Unit</div><div>{{ $user->nama_unit ?? '—' }} @if(!empty($user->kode_unit))<span class="text-gray-400">({{ $user->kode_unit }})</span>@endif</div></div>
            <div><div class="text-xs text-gray-500">ID db_user</div><div class="font-mono">{{ $user->id }}</div></div>
            <div><div class="text-xs text-gray-500">Status Unit</div><div>{{ $user->status_unit ?? '—' }}</div></div>
        </div>
    </x-card>

    <x-card>
        <x-slot name="title">Akses Aplikasi Ini</x-slot>
        @if($localUser)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><div class="text-xs text-gray-500">Role</div><div class="font-semibold">{{ $localUser->role->display_name ?? $localUser->role->name ?? '—' }}</div></div>
                <div><div class="text-xs text-gray-500">Status Akun</div><div>{{ $localUser->is_active ? 'Aktif' : 'Nonaktif' }}</div></div>
                <div><div class="text-xs text-gray-500">Login Terakhir</div><div>{{ $localUser->last_login_at?->format('d/m/Y H:i') ?? '—' }}</div></div>
                <div><div class="text-xs text-gray-500">Profil Dibuat</div><div>{{ $localUser->created_at?->format('d/m/Y H:i') ?? '—' }}</div></div>
            </div>
            <p class="mt-3 text-xs text-gray-500">Role &amp; status aktif diatur pada menu <strong>Pengaturan &rsaquo; Akses Pengguna</strong>, bukan di db_user.</p>
        @else
            <p class="text-sm text-gray-600">Pengguna ini belum memiliki profil akses di aplikasi ini. Profil dibuat otomatis saat login pertama (role default).</p>
        @endif
    </x-card>
</div>
@endsection
