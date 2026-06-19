<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\UserCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * GET /api/users  ?search= ?status= ?gender= ?role=<slug> ?per_page=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $users = User::query()
            ->with(['roles', 'nationality'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->where(fn ($w) => $w->where('name', 'ilike', $term)
                    ->orWhere('email', 'ilike', $term)
                    ->orWhere('username', 'ilike', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->query('gender')))
            ->when($request->filled('role'), function ($q) use ($request) {
                $q->whereHas('roles', fn ($r) => $r->where('slug', $request->query('role')));
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * GET /api/users/options — lightweight list for instructor/supervisor pickers.
     */
    public function options()
    {
        return User::with('roles')->orderBy('name')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'code' => $u->code,
            'name' => $u->name,
            'roles' => $u->roles->pluck('slug')->values(),
        ]);
    }

    /**
     * POST /api/users
     */
    public function store(Request $request): UserResource
    {
        $data = $this->validateData($request, creating: true);

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'nationality_id' => $data['nationality_id'] ?? null,
                'is_married' => $data['is_married'] ?? false,
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? 'active',
                'department' => $data['department'] ?? null,
            ]);
            $user->username = $this->uniqueUsername($data['first_name'], $data['last_name']);
            $user->code = app(UserCodeGenerator::class)->next();
            $user->save();
            $user->roles()->sync($data['roles']);

            return $user;
        });

        return new UserResource($user->load(['roles', 'nationality']));
    }

    /**
     * GET /api/users/{user}
     */
    public function show(User $user): UserResource
    {
        return new UserResource($user->load(['roles', 'nationality']));
    }

    /**
     * PUT/PATCH /api/users/{user}
     */
    public function update(Request $request, User $user): UserResource
    {
        $data = $this->validateData($request, creating: false, user: $user);

        // Guard: don't strip super_admin from the last super admin.
        if (array_key_exists('roles', $data)) {
            $superAdminId = Role::where('slug', 'super_admin')->value('id');
            $hadSuperAdmin = $user->roles->contains('slug', 'super_admin');
            $keepsSuperAdmin = $superAdminId && in_array($superAdminId, $data['roles']);
            if ($hadSuperAdmin && ! $keepsSuperAdmin) {
                $this->assertNotLastSuperAdmin($user);
            }
        }

        DB::transaction(function () use ($user, $data) {
            $fields = array_intersect_key($data, array_flip([
                'first_name', 'middle_name', 'last_name', 'email', 'gender',
                'date_of_birth', 'nationality_id', 'is_married', 'phone', 'status', 'department',
            ]));
            if (! empty($data['password'])) {
                $fields['password'] = $data['password'];
            }
            $user->update($fields);

            if (array_key_exists('roles', $data)) {
                $user->roles()->sync($data['roles']);
            }
        });

        return new UserResource($user->load(['roles', 'nationality']));
    }

    /**
     * DELETE /api/users/{user}
     */
    public function destroy(User $user): \Illuminate\Http\Response
    {
        if ($user->roles->contains('slug', 'super_admin')) {
            $this->assertNotLastSuperAdmin($user);
        }

        $user->delete();

        return response()->noContent();
    }

    /**
     * POST /api/users/{user}/masquerade
     * Issues a login token for the target user so an admin can act as them.
     */
    public function masquerade(User $user): \Illuminate\Http\JsonResponse
    {
        $user->loadMissing('roles');
        $token = $user->createToken('masquerade', ['masquerade'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('slug')->values(),
                'role_labels' => $user->roles->pluck('name')->values(),
                'is_admin' => $user->isAdminLevel(),
            ],
        ]);
    }

    private function validateData(Request $request, bool $creating, ?User $user = null): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'first_name' => [$req, 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => [$req, 'string', 'max:255'],
            'email' => [$req, 'email', 'max:255', 'unique:users,email' . ($user ? ',' . $user->id : '')],
            'password' => [$creating ? 'required' : 'sometimes', 'nullable', 'string', 'min:8'],
            'gender' => ['nullable', 'in:male,female'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'nationality_id' => ['nullable', 'integer', 'exists:nationalities,id'],
            'is_married' => ['boolean'],
            'phone' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
            'department' => ['nullable', 'in:COM,MAT,EEAIR,IEMIT'],
            'roles' => [$req, 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);
    }

    private function uniqueUsername(string $first, string $last): string
    {
        $base = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii(mb_substr(trim($first), 0, 1) . trim($last))));
        if ($base === '') {
            $base = 'user';
        }

        $username = $base;
        $i = 0;
        while (User::where('username', $username)->exists()) {
            $i++;
            $username = $base . $i;
        }

        return $username;
    }

    private function assertNotLastSuperAdmin(User $user): void
    {
        $remaining = User::whereHas('roles', fn ($r) => $r->where('slug', 'super_admin'))
            ->where('id', '!=', $user->id)
            ->count();

        if ($remaining === 0) {
            throw ValidationException::withMessages([
                'roles' => ['Cannot remove or demote the last super admin.'],
            ]);
        }
    }
}
