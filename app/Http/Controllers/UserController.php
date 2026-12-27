<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Support\PrivilegeGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $q = isset($filters['q']) ? trim($filters['q']) : '';

        $users = User::query()->with('roles');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $users->where(function ($query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $users = $users->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $filterState = ['q' => $q];
        $hasActiveFilters = $q !== '';

        return view('admin.users.index', compact('users', 'filterState', 'hasActiveFilters'));
    }

    public function create(): View
    {
        $roles = $this->assignableRoles();

        return view('admin.users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));
        $this->syncSingleRole($user, $request->validated('role_id'));

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage', $user);
        $user->load('roles');
        $roles = $this->assignableRoles($user);

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->fill($data);
        if ($user->isDirty('password')) {
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        // Mengganti password sendiri tidak mengeluarkan sesi yang sedang dipakai.
        if ($user->is($request->user())) {
            auth()->setUser($user);
        }

        $this->syncSingleRole($user, $request->validated('role_id'));

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->getKey() === auth()->id()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        Gate::authorize('manage', $user);
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /** Peran yang boleh diberikan pengguna saat ini, ditambah peran yang sudah melekat pada akun yang diedit. */
    private function assignableRoles(?User $target = null): Collection
    {
        return Role::query()
            ->with('permissions')
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role) => $target?->hasRole($role) || PrivilegeGuard::canAssignRole(auth()->user(), $role))
            ->values();
    }

    /** Satu user hanya satu peran; null menghapus semua peran. */
    private function syncSingleRole(User $user, ?int $roleId): void
    {
        $user->syncRoles($roleId !== null ? [$roleId] : []);
    }
}
