<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    private const ROLES = ['Admin', 'Staff', 'Notaris', 'PPAT'];

    public function index(Request $request): View|JsonResponse
    {
        $filter = $request->validate(['role' => ['nullable', Rule::in(self::ROLES)]]);
        $query = User::query()->with('roles')->select('users.*');

        if ($request->ajax()) {
            if (! empty($filter['role'])) {
                $query->role($filter['role']);
            }

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('role_display', fn (User $user) => $user->getRoleNames()->implode(', ') ?: 'Belum ada role')
                ->addColumn('created_display', fn (User $user) => $user->created_at?->format('d/m/Y') ?? '-')
                ->addColumn('actions', fn (User $user) => view('admin.users.actions', compact('user'))->render())
                ->rawColumns(['actions'])
                ->toJson();
        }

        return view('admin.users.index', [
            'role' => 'Admin',
            'dashboardRoute' => 'admin.dashboard',
            'roles' => self::ROLES,
            'selectedRole' => $filter['role'] ?? '',
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $permissionNames = $user->getAllPermissions()->pluck('name');

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first(),
            'workspace_access' => collect(['PPAT', 'Notaris'])
                ->filter(fn (string $workspace) => $permissionNames->contains($this->workspacePermission($workspace)))
                ->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->syncRoles([Role::findOrCreate($data['role'], 'web')]);
            $this->syncWorkspaceAccess($user, $data['role'], $data['workspace_access'] ?? []);

            return $user;
        });

        return response()->json(['message' => 'Akun berhasil dibuat.', 'data' => $user], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $this->validatedData($request, $user);
        $currentRole = $user->getRoleNames()->first();

        if ($user->is($request->user()) && $data['role'] !== 'Admin') {
            throw ValidationException::withMessages(['role' => 'Role akun yang sedang digunakan tidak dapat diubah.']);
        }

        if ($currentRole === 'Admin' && $data['role'] !== 'Admin' && User::role('Admin')->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'Harus tersisa minimal satu akun Admin.']);
        }

        DB::transaction(function () use ($user, $data): void {
            $attributes = ['name' => $data['name'], 'email' => $data['email']];
            if (filled($data['password'] ?? null)) {
                $attributes['password'] = $data['password'];
            }
            $user->update($attributes);
            $user->syncRoles([Role::findOrCreate($data['role'], 'web')]);
            $this->syncWorkspaceAccess($user, $data['role'], $data['workspace_access'] ?? []);
        });

        return response()->json(['message' => 'Akun dan role berhasil diperbarui.']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        if ($user->hasRole('Admin') && User::role('Admin')->count() <= 1) {
            throw ValidationException::withMessages(['user' => 'Akun Admin terakhir tidak dapat dihapus.']);
        }

        $user->delete();

        return response()->json(['message' => 'Akun berhasil dihapus.']);
    }

    private function validatedData(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'workspace_access' => ['required_if:role,Staff', 'array', 'min:1'],
            'workspace_access.*' => [Rule::in(['PPAT', 'Notaris'])],
        ], [
            'role.in' => 'Pilih role yang tersedia.',
            'password.min' => 'Password harus minimal 8 karakter.',
        ]);
    }

    private function syncWorkspaceAccess(User $user, string $role, array $workspaces): void
    {
        $permissions = $role === 'Staff'
            ? collect($workspaces)->map(fn (string $workspace) => Permission::findOrCreate($this->workspacePermission($workspace), 'web'))->all()
            : [];

        $user->syncPermissions($permissions);
    }

    private function workspacePermission(string $workspace): string
    {
        return 'staff.'.strtolower($workspace).'.work-sheets';
    }
}
