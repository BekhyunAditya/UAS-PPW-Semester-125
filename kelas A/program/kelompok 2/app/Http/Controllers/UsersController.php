<?php

namespace App\Http\Controllers;

use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UsersController extends Controller
{
    public function index()
    {
        $users = Users::all();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:customer,florist',
            'no_phone' => 'nullable|string|max:20',
            'address'  => 'nullable|string',
        ]);

        $validated['id_user']  = $this->generateId();
        $validated['password'] = Hash::make($validated['password']);
        Users::create($validated);

        return redirect()->route('users.index')
        ->with('success', 'User berhasil ditambahkan');
    }

    public function show(string $id)
    {
        $user = Users::findOrFail($id);
        return view('users.show', compact('user'));
    }

    public function edit(string $id)
    {
        $user = Users::findOrFail($id);
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, string $id)
    {
        $user = Users::findOrFail($id);

        $validated = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => 'required|email|max:100|unique:users,email,' . $id . ',id_user',
            'password' => 'nullable|string|min:6',
            'role'     => 'required|in:customer,florist',
            'no_phone' => 'nullable|string|max:20',
            'address'  => 'nullable|string',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('users.index')
        ->with('success', 'User berhasil diupdate');
    }

    public function destroy(string $id)
    {
        $user = Users::findOrFail($id);
        $user->delete();

        return redirect()->route('users.index')
        ->with('success', 'User berhasil dihapus');
    }

    private function generateId(): string
    {
        $last = Users::orderBy('id_user', 'desc')->first();
        if (!$last) {
            return 'USR001';
        }
        $number = (int) substr($last->id_user, 3);
        return 'USR' . str_pad($number + 1, 3, '0', STR_PAD_LEFT);
    }
}