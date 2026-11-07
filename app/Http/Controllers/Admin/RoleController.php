<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('name')->get(['id', 'name', 'updated_at']);

        return view('admin.roles.index', ['roles' => $roles]);
    }

    public function create(): View
    {
        return view('admin.roles.form', [
            'role' => new Role,
            'groups' => $this->permissionGroups(),
            'selected' => collect(),
        ]);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name']]);
            $role->permissions()->sync($this->withSections($data['permissions'] ?? []));

            return $role;
        });

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} created.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role,
            'groups' => $this->permissionGroups(),
            'selected' => $role->permissions()->pluck('permissions.id'),
        ]);
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        $data = $request->validated();
        $ids = $this->withSections($data['permissions'] ?? []);
        $actor = $request->user();

        if (! $actor->is_admin && (int) $actor->role_id === $role->id
            && ! Permission::whereIn('id', $ids)->where('name', 'users')->exists()) {
            return back()->withInput()->with('error', 'Keep "Staff and roles" on your own role, or you would lose access to this page.');
        }

        DB::transaction(function () use ($role, $data, $ids) {
            $role->update(['name' => $data['name']]);
            $role->permissions()->sync($ids);
        });

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        $staff = $role->users()->count();

        if ($staff > 0) {
            return back()->with('error', "Move the {$staff} staff on {$role->name} to another role before deleting it.");
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} deleted.");
    }

    /**
     * Each module with its section permission and the actions inside it, in the order of Permission::MODULES.
     *
     * @return Collection<string, array{label: string, section: ?Permission, actions: Collection<int, Permission>}>
     */
    private function permissionGroups(): Collection
    {
        $byModule = Permission::orderBy('id')->get(['id', 'name', 'module'])->groupBy('module');

        return collect(Permission::MODULES)->map(fn (string $label, string $module) => [
            'label' => $label,
            'section' => $byModule->get($module)?->firstWhere('name', $module),
            'actions' => $byModule->get($module, collect())->where('name', '!=', $module)->values(),
        ]);
    }

    /**
     * An action is useless without its section, so ticking one also grants the section.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function withSections(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $modules = Permission::whereIn('id', $ids)->pluck('module')->unique();

        return Permission::whereIn('id', $ids)
            ->orWhereIn('name', $modules)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
