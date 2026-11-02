<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Tampilkan daftar pengguna (Read + Filter + Search + Pagination)
     */
    public function index(Request $request)
    {
        $query = User::with('role');

        // Search berdasarkan Nama atau Email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan Role
        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        // Filter berdasarkan Status Akun (Aktif / Nonaktif)
        if ($request->has('is_active') && $request->is_active !== null && $request->is_active !== '') {
            $query->where('is_active', $request->is_active);
        }

        $users = $query->latest()->paginate(10)->withQueryString();
        $roles = Role::all();

        return view('admin.users.index', compact('users', 'roles'));
    }

    /**
     * Form Tambah User baru
     */
    public function create()
    {
        $roles = Role::all();
        return view('admin.users.create', compact('roles'));
    }

    /**
     * Simpan User Baru (Create)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id'  => ['required', 'exists:roles,id'],
        ]);

        User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'password'  => $validated['password'], // Otomatis di-hash oleh Model cast
            'role_id'   => $validated['role_id'],
            'is_active' => $request->has('is_active') ? (bool)$request->is_active : true,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Detail User (Read Detail)
     */
    public function show(User $user)
    {
        $user->load('role', 'sessions');
        return view('admin.users.show', compact('user'));
    }

    /**
     * Form Edit User
     */
    public function edit(User $user)
    {
        $roles = Role::all();
        return view('admin.users.edit', compact('user', 'roles'));
    }

    /**
     * Update Data User (Update)
     */
    public function update(Request $request, User $user)
    {
        // Proteksi: Super Admin tidak boleh menonaktifkan akun sendiri
        if (Auth::id() === $user->id && $request->has('is_active') && !$request->is_active) {
            return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id'  => ['required', 'exists:roles,id'],
            'is_active'=> ['required', 'boolean'],
        ]);

        // Proteksi: Jika user mengubah role dirinya sendiri dari Superadmin
        if (Auth::id() === $user->id && $user->hasRole('superadmin')) {
            $newRole = Role::find($validated['role_id']);
            if ($newRole && $newRole->slug !== 'superadmin') {
                return back()->withErrors(['role_id' => 'Anda tidak dapat mengubah role Superadmin milik Anda sendiri.']);
            }
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role_id = $validated['role_id'];
        $user->is_active = $validated['is_active'];

        $user->save();

        // Jika status dinonaktifkan, cabut session aktif user tersebut
        if (!$user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Hapus User (Delete)
     */
    public function destroy(User $user)
    {
        // Proteksi: Super Admin tidak boleh menghapus akun sendiri
        if (Auth::id() === $user->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        try {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
            return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus.');
        } catch (\QueryException $e) {
            return back()->withErrors(['error' => 'Gagal menghapus pengguna karena data masih terikat dengan record lain.']);
        }
    }

    /**
     * Toggle Status Aktif / Nonaktif via Tombol Cepat
     */
    public function toggleStatus(User $user)
    {
        if (Auth::id() === $user->id) {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        if (!$user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }
}