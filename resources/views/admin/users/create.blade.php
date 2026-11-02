@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6 pb-4 border-b border-black flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-serif font-bold text-black tracking-tight">Tambah Pengguna Baru</h1>
            <p class="text-sm text-gray-600 mt-1">Buat akun pengguna baru dan tentukan hak akses rolenya.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-gray-100 border border-black text-sm font-medium rounded hover:bg-gray-200 transition">
            ← Kembali
        </a>
    </div>

    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-500 text-rose-900 rounded text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.users.store') }}" method="POST" class="bg-white border border-black rounded p-6 shadow-sm space-y-4">
        @csrf

        <div>
            <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name') }}" required 
                   class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Alamat Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required 
                   class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Role / Peran</label>
            <select name="role_id" required class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
                <option value="">Pilih Role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                        {{ ucfirst($role->name) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Password</label>
            <input type="password" name="password" required 
                   class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Konfirmasi Password</label>
            <input type="password" name="password_confirmation" required 
                   class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
        </div>

        <div class="flex items-center space-x-2 pt-2">
            <input type="checkbox" name="is_active" id="is_active" value="1" checked class="rounded border-gray-400 text-black focus:ring-black">
            <label for="is_active" class="text-sm text-gray-700 font-medium">Akun Aktif</label>
        </div>

        <div class="pt-4 border-t border-gray-200 flex justify-end space-x-3">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-white border border-black text-sm font-medium rounded hover:bg-gray-100">Batal</a>
            <button type="submit" class="px-4 py-2 bg-emerald-300 hover:bg-emerald-400 border border-black text-black text-sm font-medium rounded transition">Simpan Pengguna</button>
        </div>
    </form>
</div>
@endsection