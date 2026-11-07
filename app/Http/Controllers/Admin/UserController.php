<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = trim($filters['q'] ?? '');
        $like = '%'.addcslashes($search, '%_\\').'%';

        $users = User::query()
            ->select(['id', 'name', 'email', 'phone', 'is_admin', 'role_id', 'created_at'])
            ->with('role:id,name')
            ->where(fn (Builder $query) => $query->where('is_admin', true)->orWhereNotNull('role_id'))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)))
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User, 'roles' => $this->roles()]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role_id' => $data['role_id'],
        ]);

        return redirect()->route('admin.users.index')->with('success', "{$user->name} can now sign in to the admin.");
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureEditable($request->user(), $user);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->roles()]);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureEditable($request->user(), $user);

        $data = $request->validated();

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        // Changing your own role could lock you out, so it is only changed by someone else.
        if (! $user->is($request->user())) {
            $user->role_id = $data['role_id'] ?? null;
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('success', "{$user->name} updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureEditable($request->user(), $user);

        if ($user->is_admin) {
            return back()->with('error', 'Owner accounts cannot be deleted.');
        }

        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "{$user->name} no longer has admin access.");
    }

    /**
     * Shopper accounts are not managed here, and staff cannot take over an owner by resetting their password.
     */
    private function ensureEditable(User $actor, User $user): void
    {
        abort_unless($user->canAccessAdmin(), 404);
        abort_if($user->is_admin && ! $actor->is_admin, 403, 'Only an owner can change an owner account.');
    }

    /**
     * @return Collection<int, Role>
     */
    private function roles(): Collection
    {
        return Role::orderBy('name')->get(['id', 'name']);
    }
}
