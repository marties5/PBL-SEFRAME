@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-serif font-bold text-black tracking-tight">User Management</h1>
            <p class="text-sm text-gray-600 mt-1">Kelola daftar akun, role, dan status pengguna sistem.</p>
        </div>
        <div>
            <a href="{{ route('admin.users.create') }}" class="px-4 py-2 bg-emerald-300 hover:bg-emerald-400 border border-black text-black text-sm font-medium rounded transition shadow-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Tambah User</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-600 text-emerald-900 rounded text-sm">
            {{ session('success') }}
        </div>
    @endif

    <!-- Filter & Search Bar Lengkap (Nama/Email, Role, & Status) -->
    <div class="bg-white border border-black rounded p-4 mb-6 shadow-sm">
        <form action="{{ route('admin.users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Cari Nama / Email</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik nama atau email..." 
                       class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Filter Role</label>
                <select name="role" class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
                    <option value="">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ request('role') == $role->id ? 'selected' : '' }}>
                            {{ ucfirst($role->name) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Filter Status</label>
                <select name="status" class="w-full text-sm border border-gray-400 rounded px-3 py-2 focus:outline-none focus:border-black">
                    <option value="">Semua Status</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-black text-white text-sm font-medium rounded hover:bg-neutral-800 transition inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <span>Cari</span>
                </button>
                <a href="{{ route('admin.users.index') }}" class="w-full text-center px-4 py-2 bg-gray-100 border border-black text-sm font-medium rounded hover:bg-gray-200 inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-gray-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                    </svg>
                    <span>Reset</span>
                </a>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="bg-white border border-black rounded overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-black text-xs font-semibold uppercase text-gray-700">
                        <th class="px-6 py-3">Nama</th>
                        <th class="px-6 py-3">Email</th>
                        <th class="px-6 py-3">Role</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Dibuat</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($users as $user)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-6 py-4 font-medium text-black">{{ $user->name }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $user->email }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 text-xs font-medium bg-gray-100 border border-black rounded whitespace-nowrap">
                                    {{ ucfirst($user->role->name ?? 'User') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 text-xs font-medium rounded border inline-flex items-center gap-1.5 {{ $user->is_active ? 'bg-emerald-100 border-emerald-600 text-emerald-800' : 'bg-rose-100 border-rose-600 text-rose-800' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
                                    <span>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500 whitespace-nowrap">{{ $user->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.show', $user) }}" class="px-3 py-1 bg-white border border-black text-xs font-medium rounded hover:bg-gray-100 whitespace-nowrap">Detail</a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="px-3 py-1 bg-emerald-200 border border-black text-xs font-medium rounded hover:bg-emerald-300 whitespace-nowrap">Edit</a>
                                    
                                    <!-- Tombol Status Aksi -->
                                    <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline-flex m-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1 border border-black text-xs font-medium rounded text-center w-[105px] whitespace-nowrap {{ $user->is_active ? 'bg-amber-100 hover:bg-amber-200 text-amber-900' : 'bg-emerald-100 hover:bg-emerald-200 text-emerald-900' }}">
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline-flex m-0" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1 bg-rose-100 border border-black text-xs font-medium rounded hover:bg-rose-200 text-rose-900 whitespace-nowrap">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500 text-sm">
                                Tidak ada data pengguna yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if(method_exists($users, 'links'))
            <div class="p-4 border-t border-gray-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection