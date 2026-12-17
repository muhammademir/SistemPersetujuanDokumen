<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'role'      => ['sometimes', 'nullable', 'string', 'in:all,pemohon,penilai,admin'],
            'is_active' => ['sometimes', 'nullable', 'string', 'in:all,1,0,true,false'],
            'per_page'  => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()->with('roles');

        $search = trim((string) ($validated['search'] ?? ''));
        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($escaped, $operator) {
                $q->where('name', $operator, "%{$escaped}%")
                    ->orWhere('email', $operator, "%{$escaped}%");
            });
        }

        $role = $validated['role'] ?? null;
        if ($role !== null && $role !== '' && $role !== 'all') {
            $query->role($role);
        }

        $activeFilter = $validated['is_active'] ?? null;
        if ($activeFilter !== null && $activeFilter !== '' && $activeFilter !== 'all') {
            $isActive = in_array($activeFilter, ['1', 'true'], true);
            $query->where('is_active', $isActive);
        }

        $perPage = (int) ($validated['per_page'] ?? 15);

        $roleCounts = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->join('users', function ($join) {
                $join->on('users.id', '=', 'model_has_roles.model_id')
                    ->whereNull('users.deleted_at');
            })
            ->where('model_has_roles.model_type', User::class)
            ->selectRaw('roles.name as role_name, COUNT(*) as total')
            ->groupBy('roles.name')
            ->pluck('total', 'role_name')
            ->map(fn ($v) => (int) $v)
            ->all();

        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();

        return UserResource::collection(
            $query->latest('created_at')->paginate($perPage)->withQueryString()
        )->additional([
            'summary' => [
                'total'    => $totalUsers,
                'active'   => $activeUsers,
                'inactive' => $totalUsers - $activeUsers,
                'by_role'  => [
                    'pemohon' => $roleCounts['pemohon'] ?? 0,
                    'penilai' => $roleCounts['penilai'] ?? 0,
                    'admin'   => $roleCounts['admin'] ?? 0,
                ],
            ],
        ]);
    }

    public function store(StoreAdminUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = new User([
                'name'              => $validated['name'],
                'email'             => $validated['email'],
                'password'          => Hash::make($validated['password']),
                'email_verified_at' => now(),
            ]);
            $user->is_active = (bool) ($validated['is_active'] ?? true);
            $user->save();

            $user->syncRoles([$validated['role']]);

            return $user;
        });

        return (new UserResource($user->load('roles')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAdminUserRequest $request, User $user): JsonResponse|UserResource
    {
        $validated = $request->validated();
        $actor = $request->user();

        if ($user->id === $actor->id) {
            if (array_key_exists('is_active', $validated) && ! $validated['is_active']) {
                return response()->json([
                    'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ], 422);
            }

            if (array_key_exists('role', $validated) && $validated['role'] !== 'admin') {
                return response()->json([
                    'message' => 'Anda tidak dapat mengubah role admin akun Anda sendiri.',
                ], 422);
            }
        }

        $previousRole = $user->roles->pluck('name')->first();
        $wasActive = (bool) $user->is_active;

        DB::transaction(function () use ($user, $validated) {
            $updates = [];
            if (array_key_exists('name', $validated)) {
                $updates['name'] = $validated['name'];
            }
            if (array_key_exists('email', $validated)) {
                $updates['email'] = $validated['email'];
            }
            if (array_key_exists('is_active', $validated)) {
                $updates['is_active'] = (bool) $validated['is_active'];
            }

            if ($updates !== []) {
                $user->forceFill($updates)->save();
            }

            if (array_key_exists('role', $validated)) {
                $user->syncRoles([$validated['role']]);
            }
        });

        $user->refresh()->load('roles');
        $newRole = $user->roles->pluck('name')->first();
        $nowActive = (bool) $user->is_active;

        // Revoke active tokens and sessions immediately when deactivated or role changes.
        if (($wasActive && ! $nowActive) || ($previousRole !== $newRole)) {
            $this->revokeUserCredentials($user);
        }

        return new UserResource($user);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Gunakan halaman Pengaturan Akun untuk mengubah kata sandi Anda sendiri.',
            ], 422);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        $this->revokeUserCredentials($user);

        return response()->json([
            'message' => 'Kata sandi pengguna berhasil direset.',
        ]);
    }

    private function revokeUserCredentials(User $user): void
    {
        $user->tokens()->delete();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}
