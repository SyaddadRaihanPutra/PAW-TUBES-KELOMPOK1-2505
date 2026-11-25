<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('role')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->role_id, fn ($q, $r) => $q->where('role_id', $r))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));
        $users = apply_sort($query, ['name' => 'name', 'email' => 'email', 'created_at' => 'created_at'], 'name')
            ->paginate(15)->withQueryString();

        return view('users.index', ['users' => $users, 'roles' => Role::orderBy('id')->get()]);
    }

    public function create()
    {
        return $this->formResponse('users.form', ['user' => new User(['is_active' => true]), 'roles' => Role::orderBy('id')->get()], 'Tambah akun', 'Akun pengguna');
    }

    public function store(UserRequest $request)
    {
        User::create($request->safe()->only(['name', 'email', 'role_id', 'password']) + ['is_active' => $request->boolean('is_active')]);

        return $this->successResponse($request, route('users.index'), 'Akun berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return $this->formResponse('users.form', ['user' => $user, 'roles' => Role::orderBy('id')->get()], 'Ubah akun', 'Akun pengguna');
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->safe()->only(['name', 'email', 'role_id']);
        $isSelf = $user->is($request->user());
        if ($isSelf) {
            // Admin tidak boleh menonaktifkan atau menurunkan peran akunnya sendiri.
            $data['role_id'] = $user->role_id;
        } else {
            $data['is_active'] = $request->boolean('is_active');
        }
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }
        $user->update($data);

        return $this->successResponse($request, route('users.index'), 'Akun berhasil diubah.');
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Akun '.$user->name.' '.($user->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if ($user->hasActivity()) {
            return back()->with('error', "Akun {$user->name} sudah memiliki riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan akun sebagai gantinya.");
        }
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Akun berhasil dihapus.');
    }
}
