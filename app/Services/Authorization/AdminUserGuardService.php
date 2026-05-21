<?php

namespace App\Services\Authorization;

use App\Models\User;

class AdminUserGuardService
{
    public function validateUpdate(User $actor, User $target, string $nextRole): ?array
    {
        if ($this->wouldRemoveLastAdmin($target, $nextRole)) {
            return $this->error(422, 'admin.cannot_remove_last_admin');
        }

        $isSelf = $target->is($actor);
        $adminTargetError = $this->validateAdminTargetAccess($actor, $target, $isSelf);

        if ($adminTargetError) {
            return $adminTargetError;
        }

        if ($target->is_admin && $isSelf && $nextRole !== 'Admin') {
            return $this->error(403, 'admin.cannot_demote_self_super_admin');
        }

        return null;
    }

    public function validateDelete(User $actor, User $target): ?array
    {
        if ($target->is($actor)) {
            return $this->error(422, 'admin.cannot_delete_self');
        }

        $adminTargetError = $this->validateAdminTargetAccess($actor, $target, false);

        if ($adminTargetError) {
            return $adminTargetError;
        }

        if ($target->isAdmin() && $this->adminCount() <= 1) {
            return $this->error(422, 'admin.cannot_delete_last_admin');
        }

        return null;
    }

    private function validateAdminTargetAccess(User $actor, User $target, bool $isSelf): ?array
    {
        if ($actor->isSuperAdmin() && $target->hasRole('Admin') && ! $isSelf) {
            return $this->error(403, 'admin.super_admin_cannot_modify_admin');
        }

        if ($target->is_admin && $actor->is_admin && ! $isSelf) {
            return $this->error(403, 'admin.cannot_modify_other_super_admin');
        }

        if ($target->isAdmin() && ! $actor->is_admin && ! $isSelf) {
            return $this->error(403, 'admin.cannot_modify_other_admin');
        }

        return null;
    }

    private function wouldRemoveLastAdmin(User $user, string $nextRole): bool
    {
        return $user->isAdmin()
            && $nextRole !== 'Admin'
            && $this->adminCount() <= 1;
    }

    private function adminCount(): int
    {
        return User::query()
            ->where(function ($query) {
                $query->where('is_admin', true)
                    ->orWhereHas('role', fn ($roleQuery) => $roleQuery->where('name', 'Admin'));
            })
            ->count();
    }

    private function error(int $status, string $messageKey): array
    {
        return [
            'status' => $status,
            'message_key' => $messageKey,
        ];
    }
}
