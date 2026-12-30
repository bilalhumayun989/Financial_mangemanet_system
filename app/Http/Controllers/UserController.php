<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * The owner's Users & Roles page: who can log in, and with which role.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'roles' ? 'roles' : 'users';

        return view('users.index', [
            'tab' => $tab,
            'users' => User::query()->with('role')->orderByDesc('is_owner')->orderBy('name')->get(),
            'roles' => Role::query()->withCount('users')->orderBy('name')->get(),
            'editingUser' => $tab === 'users' && $request->filled('edit') ? User::query()->findOrFail($request->integer('edit')) : null,
            'editingRole' => $tab === 'roles' && $request->filled('edit') ? Role::query()->findOrFail($request->integer('edit')) : null,
            'actions' => config('access.actions'),
            'groups' => config('access.groups'),
            'editLabels' => config('access.edit_labels'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = User::query()->create($this->validated($request));

        return redirect()->route('users.index')->with('success', "Login for {$user->name} is ready. They log in with {$user->email} and the password you typed.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if (! $data['is_owner'] || ! $data['is_active']) {
            $this->keepAnOwner($user, 'role');
        }
        if ($user->is(Auth::user()) && ! $data['is_active']) {
            throw ValidationException::withMessages(['is_active' => 'You cannot turn off your own login.']);
        }

        $user->update($data);
        if ($user->is(Auth::user())) {
            // Keeps the owner logged in after changing their own password.
            Auth::setUser($user);
        }

        return redirect()->route('users.index')->with('success', "{$user->name} updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            throw ValidationException::withMessages(['role' => 'You cannot delete your own login.']);
        }
        $this->keepAnOwner($user, 'role');
        $user->delete();

        return redirect()->route('users.index')->with('success', "Login for {$user->name} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'max:72', Password::min(8)],
            'role' => ['required', 'string', Rule::in(['owner', ...Role::query()->pluck('id')->map(fn (int $id): string => (string) $id)])],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'role.required' => 'Choose a role. Make one in the Roles tab first if the list is empty.',
            'email.unique' => 'This email already has a login.',
        ]);
        $isOwner = $data['role'] === 'owner';

        return [
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $isOwner ? null : (int) $data['role'],
            'is_owner' => $isOwner,
            'is_active' => $user === null || $request->boolean('is_active'),
            ...(filled($data['password'] ?? null) ? ['password' => $data['password']] : []),
        ];
    }

    /**
     * Without an owner nobody could manage logins any more.
     */
    private function keepAnOwner(User $user, string $field): void
    {
        $isLastOwner = $user->is_owner && $user->is_active
            && User::query()->where('is_owner', true)->where('is_active', true)->whereKeyNot($user->id)->doesntExist();
        if ($isLastOwner) {
            throw ValidationException::withMessages([$field => 'This is the only owner. Make another owner first.']);
        }
    }
}
