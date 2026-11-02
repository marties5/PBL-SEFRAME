@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6 pb-4 border-b border-black flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-serif font-bold text-black tracking-tight">Detail Pengguna</h1>
            <p class="text-sm text-gray-600 mt-1">Informasi profil dan data akun pengguna.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.users.edit', $user) }}" class="px-4 py-2 bg-emerald-300 hover:bg-emerald-400 border border-black text-black text-sm font-medium rounded transition">
                Edit User
            </a>
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-gray-100 border border-black text-sm font-medium rounded hover:bg-gray-200 transition">
                ← Kembali
            </a>
        </div>
    </div>

    <div class="bg-white border border-black rounded p-6 shadow-sm space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <span class="block text-xs font-semibold uppercase text-gray-500">Nama Lengkap</span>
                <span class="text-base font-medium text-black mt-1 block">{{ $user->name }}</span>
            </div>

            <div>
                <span class="block text-xs font-semibold uppercase text-gray-500">Alamat Email</span>
                <span class="text-base font-medium text-black mt-1 block">{{ $user->email }}</span>
            </div>

            <div>
                <span class="block text-xs font-semibold uppercase text-gray-500">Role / Peran</span>
                <span class="inline-block mt-1 px-2.5 py-1 text-xs font-medium bg-gray-100 border border-black rounded">
                    {{ ucfirst($user->role->name ?? 'User') }}
                </span>
            </div>

            <div>
                <span class="block text-xs font-semibold uppercase text-gray-500">Status Akun</span>
                <span class="inline-block mt-1 px-2.5 py-1 text-xs font-medium rounded border {{ $user->is_active ? 'bg-emerald-100 border-emerald-600 text-emerald-800' : 'bg-rose-100 border-rose-600 text-rose-800' }}">
                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>

            <div>
                <span class="block text-xs font-semibold uppercase text-gray-500">Akun Dibuat</span>
                <span class="text-sm text-gray-800 mt-1 block">{{ $user->created_at->format('d M Y, H:i') }}</span>
            </div>

            <div>
                <span class="block text-xs font-semibold uppercase text-gray-500">Terakhir Diperbarui</span>
                <span class="text-sm text-gray-800 mt-1 block">{{ $user->updated_at->format('d M Y, H:i') }}</span>
            </div>
        </div>
    </div>
</div>
@endsection