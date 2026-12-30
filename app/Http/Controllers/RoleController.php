<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $role = Role::query()->create($this->validated($request));

        return redirect()->route('users.index', ['tab' => 'roles'])->with('success', "Role {$role->name} saved. Give it to a person in the Users tab.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $role->update($this->validated($request, $role));

        return redirect()->route('users.index', ['tab' => 'roles'])->with('success', "Role {$role->name} updated. It works from the next page they open.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['name' => "People still use the role {$role->name}. Give them another role first."]);
        }
        $role->delete();

        return redirect()->route('users.index', ['tab' => 'roles'])->with('success', "Role {$role->name} deleted.");
    }

    /**
     * @return array{name: string, permissions: array<string, list<string>>}
     */
    private function validated(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::notIn(['owner', 'Owner', 'OWNER']), Rule::unique('roles', 'name')->ignore($role?->id)],
            'permissions' => ['required', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', Rule::in(array_keys(config('access.actions')))],
        ], [
            'name.not_in' => 'Owner is built in. Choose another role name.',
            'permissions.required' => 'Tick at least one page for this role.',
        ]);

        return ['name' => $data['name'], 'permissions' => Role::cleanPermissions($data['permissions'])];
    }
}
