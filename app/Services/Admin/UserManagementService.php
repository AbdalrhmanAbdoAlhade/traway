<?php

namespace App\Services\Admin;

use App\Exceptions\BusinessRuleException;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\AuthorizationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Platform staff and customer administration.
 *
 * Platform staff always receive a membership of the platform organization, so
 * their permissions are evaluated inside the platform tenant like any other
 * membership. There is no global bypass.
 */
class UserManagementService
{
    public function __construct(
        private readonly AuthorizationService $authz) {}

    /**
     * @param  array{q?:string,status?:string,type?:string,per_page?:int}  $filters
     */
    public function query(array $filters = []): Builder
    {
        $query = User::query()->withCount('memberships');

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q
                ->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('phone', 'like', $term));
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (($filters['type'] ?? null) === 'staff') {
            $query->whereHas('memberships', fn ($q) => $q
                ->where('status', Membership::STATUS_ACTIVE)
                ->whereHas('organization', fn ($o) => $o->where('type', Organization::TYPE_PLATFORM)));
        }

        if (($filters['type'] ?? null) === 'customer') {
            $query->whereDoesntHave('memberships', fn ($q) => $q
                ->whereHas('organization', fn ($o) => $o->where('type', Organization::TYPE_PLATFORM)));
        }

        return $query->latest('id');
    }

    public function paginate(Builder $query, int $perPage = 20): LengthAwarePaginator
    {
        return $query->paginate(min(max($perPage, 1), 100));
    }

    /**
     * @param  array{name:string,email:string,phone?:?string,password:string,role:string}  $data
     */
    public function createStaff(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data) {
            $platform = $this->platformOrganization();
            $this->authz->useTeam($platform);

            $role = Role::query()
                ->where('organization_id', $platform->getKey())
                ->where('family', Role::FAMILY_PLATFORM)
                ->where('name', $data['role'])
                ->first();

            if ($role === null) {
                throw new BusinessRuleException('The selected platform role does not exist.');
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            $membership = Membership::create([
                'user_id' => $user->getKey(),
                'organization_id' => $platform->getKey(),
                'status' => Membership::STATUS_ACTIVE,
                'is_owner' => false,
                'accepted_at' => now(),
            ]);

            $user->assignRole($role);
            $this->authz->invalidate($membership);

            return $user->refresh()->load('memberships');
        });
    }

    /**
     * @param  array{name?:string,phone?:?string,status?:string}  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        $user->fill(array_intersect_key($data, array_flip(['name', 'phone', 'status'])))->save();

        return $user->refresh();
    }

    public function setStatus(User $user, string $status, User $actor): User
    {
        if (! in_array($status, ['active', 'suspended', 'banned'], true)) {
            throw new BusinessRuleException('Unsupported user status.');
        }

        if ((int) $user->getKey() === (int) $actor->getKey() && $status !== 'active') {
            throw new BusinessRuleException('You cannot suspend your own account.');
        }

        $user->forceFill(['status' => $status])->save();

        $user->tokens()->delete();

        return $user->refresh();
    }

    public function assignRole(User $staff, Role $role, User $actor): void
    {
        $platform = $this->platformOrganization();

        if ((int) $role->organization_id !== (int) $platform->getKey()) {
            throw new BusinessRuleException('Only platform roles can be assigned to platform staff.');
        }

        $membership = $staff->memberships()
            ->where('organization_id', $platform->getKey())
            ->where('status', Membership::STATUS_ACTIVE)
            ->first();

        if ($membership === null) {
            throw new BusinessRuleException('The user is not an active platform staff member.');
        }

        $this->authz->useTeam($platform);
        $staff->syncRoles([$role]);
        $this->authz->invalidate($membership);

    }

    private function platformOrganization(): Organization
    {
        return Organization::query()
            ->where('type', Organization::TYPE_PLATFORM)
            ->where('status', Organization::STATUS_ACTIVE)
            ->firstOrFail();
    }
}
