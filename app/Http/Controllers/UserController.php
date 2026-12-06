<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Administrator only (route middleware role:admin). */
class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('role')->orderBy('name')->paginate(15)]);
    }

    public function store(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', Password::min(8)],
        ]);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = $data['role'];
        $user->save();

        $audit->record('USER_CREATED', 'User', $user->id, ['email' => $user->email, 'role' => $user->role], $request->user());

        return redirect()->route('users.index')->with('success', __('User created.'));
    }

    public function update(Request $request, User $user, AuditService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['nullable', Password::min(8)],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => __('You cannot remove your own administrator role.')]);
        }

        $user->name = $data['name'];
        $user->role = $data['role'];
        if (!empty($data['password'])) $user->password = $data['password'];
        $user->save();

        $audit->record('USER_UPDATED', 'User', $user->id, ['role' => $user->role], $request->user());

        return redirect()->route('users.index')->with('success', __('User updated.'));
    }

    public function destroy(Request $request, User $user, AuditService $audit)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => __('You cannot delete your own account.')]);
        }
        if ($user->shipments()->exists()) {
            return back()->withErrors(['user' => __('This customer owns shipments and cannot be deleted.')]);
        }

        $audit->record('USER_DELETED', 'User', $user->id, ['email' => $user->email], $request->user());
        $user->delete();

        return redirect()->route('users.index')->with('success', __('User deleted.'));
    }
}
