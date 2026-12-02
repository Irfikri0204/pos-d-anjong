<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Exceptions\BusinessException;
use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): View
    {
        return view('users.index');
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User, 'roles' => Role::cases()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated());

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user->load('roles'), 'roles' => Role::cases()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->users->update($user->load('roles'), $request->validated(), $request->user());
        } catch (BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil diperbarui.");
    }

    public function password(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Ubah password Anda sendiri lewat menu Profil Saya.');
        }

        $this->users->resetPassword($user, $request->validated('password'));

        return redirect()->route('users.index')->with('success', "Password {$user->name} berhasil direset. Sesi login lamanya sudah diakhiri.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            $this->users->delete($user, $request->user());
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil dihapus.");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil dipulihkan.");
    }
}
