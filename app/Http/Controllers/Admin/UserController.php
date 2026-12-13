<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.pengguna.index', ['users' => $users]);
    }

    // Ubah role seorang pengguna (user <-> admin).
    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', 'in:user,admin'],
        ]);

        // Cegah admin mengubah role akun sendiri agar tidak terkunci keluar dari dashboard.
        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun sendiri.');
        }

        $user->update(['role' => $data['role']]);

        return back()->with('success', "Role {$user->name} diubah menjadi {$data['role']}.");
    }
}
