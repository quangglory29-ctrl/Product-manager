<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isSuperAdmin = $this->is_admin && is_null($this->role_id);
        $roleName = $this->role?->name;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'birthday' => $this->birthday,
            'phone' => $this->phone,
            'hometown' => $this->hometown,
            'avatar' => $this->avatar,
            'avatar_url' => $this->avatar ? asset('storage/' . $this->avatar) : null,
            'role' => $isSuperAdmin ? 'Super Admin' : $roleName,
            'real_role' => $roleName,
            'roles' => $isSuperAdmin ? collect(['Super Admin']) : $this->getRoleNames()->values(),
            'permissions' => $this->getAllPermissions()->pluck('name')->values(),
            'is_admin' => $this->isAdmin(),
            'is_super_admin' => $isSuperAdmin,
        ];
    }
}
