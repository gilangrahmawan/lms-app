<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function dashboard()
    {
        $totalMurid = User::role('murid')->count();
        $totalGuru = User::role('guru')->count();
        
        // Since we are checking courses, let's assume Course model has is_published or similar
        // For now, let's query the courses.
        $kursusMenunggu = \App\Models\Course::where('is_published', false)->count();
        $totalKursusAktif = \App\Models\Course::where('is_published', true)->count();

        return view('admin.dashboard', compact('totalMurid', 'totalGuru', 'kursusMenunggu', 'totalKursusAktif'));
    }

    public function index()
    {
        return view('admin.users');
    }

    public function edit(User $user)
    {
        return view('admin.edit-user', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ]);

        $user->update($request->only('name', 'email'));

        return redirect()->route('admin.users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    public function toggleActive(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Admin tidak dapat mengubah status akun sendiri.');
        }

        $user->active = ! $user->active;
        $user->save();

        return back()->with('success', $user->active ? 'User berhasil diaktifkan.' : 'User berhasil dinonaktifkan.');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Admin tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dihapus.');
    }
}
