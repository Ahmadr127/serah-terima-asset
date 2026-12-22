@extends('layouts.app')

@section('title', 'Profil User')

@section('content')
<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
    <div class="p-6 bg-white border-b border-gray-200">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900">Profil Saya</h2>
        </div>

        <div class="bg-gray-50 p-6 rounded-lg shadow-inner">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-12">
                
                <!-- Nama Lengkap -->
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Nama Lengkap</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">{{ $user->name }}</span>
                </div>

                <!-- NIK -->
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">NIK</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">{{ $user->nik ?? '-' }}</span>
                </div>

                <!-- Username -->
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Username</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">{{ $user->username }}</span>
                </div>

                <!-- Email -->
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Email</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">{{ $user->email ?? '-' }}</span>
                </div>

                <!-- Role -->
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Role</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">
                        @if($user->role)
                            <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full 
                                @if($user->role->name === 'admin') bg-red-100 text-red-800
                                @elseif($user->role->name === 'librarian') bg-blue-100 text-blue-800
                                @else bg-green-100 text-green-800 @endif">
                                {{ $user->role->display_name }}
                            </span>
                        @else
                            <span class="text-gray-500 italic">Tidak ada role</span>
                        @endif
                    </span>
                </div>

                <!-- Organization Unit -->
                <div class="flex flex-col">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Unit Organisasi</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">
                        {{ $user->unit_name ?? '-' }}
                    </span>
                </div>

                <!-- Tanggal Bergabung -->
                <div class="flex flex-col md:col-span-2">
                    <span class="text-sm font-semibold text-gray-500 uppercase tracking-wider">Bergabung Sejak</span>
                    <span class="mt-1 text-lg font-medium text-gray-900">{{ $user->created_at->format('d F Y') }}</span>
                </div>

            </div>
        </div>

        <div class="mt-8 bg-white border border-gray-200 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900">Ubah Password</h3>
            <p class="text-sm text-gray-500 mt-1 mb-4">
                Password diverifikasi dan disimpan di <strong>Main SSO</strong>, lalu otomatis berlaku di seluruh
                aplikasi yang terhubung.
            </p>

            <form action="{{ route('profile.password.update') }}" method="POST" class="max-w-xl space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700">Password Saat Ini</label>
                    <input type="password" name="current_password" id="current_password" required autocomplete="current-password"
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('current_password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password Baru</label>
                    <input type="password" name="password" id="password" required minlength="6" autocomplete="new-password"
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-gray-500">Minimal 6 karakter.</p>
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="6" autocomplete="new-password"
                        class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 rounded-md bg-blue-600 text-sm font-semibold text-white hover:bg-blue-700">
                        Simpan Password
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-8">
            <p class="text-sm text-gray-500">
                <i class="fas fa-info-circle mr-1"></i> Data identitas (nama, NIP, email, unit) bersumber dari aplikasi
                <strong>main-sso</strong> dan tidak dapat diubah dari sini. Hubungi admin SSO untuk
                perubahan data. Role &amp; status aktif diatur admin melalui menu <strong>Pengaturan &rsaquo; Akses Pengguna</strong>.
            </p>
        </div>
    </div>
</div>
@endsection
