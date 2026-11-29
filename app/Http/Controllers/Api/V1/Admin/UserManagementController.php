<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserManagementController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'string', 'max:30'],
            'type' => ['sometimes', 'in:staff,customer'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return UserResource::collection(
            $this->users->paginate($this->users->query($validated), $validated['per_page'] ?? 20)
        );
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('memberships.organization'));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->createStaff($request->validated(), $request->user());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        return new UserResource($this->users->update($user, $request->validated(), $request->user()));
    }

    public function suspend(Request $request, User $user): UserResource
    {
        return new UserResource($this->users->setStatus($user, 'suspended', $request->user()));
    }

    public function activate(Request $request, User $user): UserResource
    {
        return new UserResource($this->users->setStatus($user, 'active', $request->user()));
    }

    public function block(Request $request, User $user): UserResource
    {
        return new UserResource($this->users->setStatus($user, 'banned', $request->user()));
    }

    public function assignRole(Request $request, User $user): UserResource
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::query()->findOrFail((int) $validated['role_id']);

        $this->users->assignRole($user, $role, $request->user());

        return new UserResource($user->refresh()->load('memberships.organization'));
    }
}
