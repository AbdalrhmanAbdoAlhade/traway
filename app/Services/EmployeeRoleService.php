<?php

namespace App\Services;

use App\Models\EmployeeRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class EmployeeRoleService
{
    public function listFor(User $user)
    {
        return EmployeeRole::query()
            ->where('partner_id', $user->partner_id)
            ->withCount('users')
            ->orderBy('is_system', 'desc')
            ->orderBy('name->ar')
            ->get();
    }

    public function create(User $creator, array $data): EmployeeRole
    {
        $this->ensureUniqueNames(
            $creator->partner_id,
            $data['name']
        );

        return EmployeeRole::create([
            'partner_id' => $creator->partner_id,
            'name' => $data['name'],
            'permissions' => $data['permissions'],
            'is_system' => false,
            'created_by' => $creator->id,
        ]);
    }

    public function update(EmployeeRole $role, array $data): EmployeeRole
    {
        $this->ensureEditable($role);

        if (isset($data['name'])) {
            $this->ensureUniqueNames(
                $role->partner_id,
                $data['name'],
                $role->id
            );
        }

        $role->update($data);

        return $role->refresh();
    }

    public function delete(EmployeeRole $role): void
    {
        $this->ensureEditable($role);

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => [__('messages.role_has_members')],
            ]);
        }

        $role->delete();
    }

    public function ensureEditable(EmployeeRole $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => [__('messages.system_role_locked')],
            ]);
        }
    }

    /**
     * Ensure Arabic and English role names are unique
     * within the same partner.
     */
    protected function ensureUniqueNames(
        ?int $partnerId,
        array $names,
        ?int $ignoreRoleId = null
    ): void {
        foreach (['ar', 'en'] as $locale) {
            if (empty($names[$locale])) {
                continue;
            }

            $exists = EmployeeRole::query()
                ->where('partner_id', $partnerId)
                ->whereJsonContains(
                    "name->{$locale}",
                    $names[$locale]
                )
                ->when(
                    $ignoreRoleId,
                    fn ($query) => $query->where(
                        'id',
                        '!=',
                        $ignoreRoleId
                    )
                )
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    "name.{$locale}" => [
                        __('validation.unique', [
                            'attribute' => __(
                                "attributes.role_name_{$locale}"
                            ),
                        ]),
                    ],
                ]);
            }
        }
    }

    /**
     * Ensure the role belongs to the same partner.
     */
    public function ensureOwnedBy(EmployeeRole $role, User $user): void
    {
        if ($role->partner_id !== $user->partner_id) {
            abort(403, __('messages.forbidden'));
        }
    }
}
