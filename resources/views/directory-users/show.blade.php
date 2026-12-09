@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
<div class="w-full space-y-4">
    <div>
        <a href="{{ route('directory-users.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Pengguna</h1>
        <p class="text-sm text-gray-500">Sumber: db_user (read-only)</p>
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
