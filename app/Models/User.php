<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Permission;
<<<<<<< Updated upstream
=======
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Post;
use Illuminate\Support\Str;
use Override;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Message;
>>>>>>> Stashed changes

#[Fillable(['name', 'first_name', 'last_name', 'email', 'password', 'is_admin', 'birthday', 'phone', 'avatar', 'hometown', 'role_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

<<<<<<< Updated upstream
=======
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function sentFriendRequests(): HasMany
    {
        return $this->hasMany(FriendRequest::class, 'sender_id');
    }

    public function receivedFriendRequests(): HasMany
    {
        return $this->hasMany(FriendRequest::class, 'receiver_id');
    }

    public function friendships(): HasMany
    {
        return $this->hasMany(Friendship::class);
    }

    public function friends(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friendships', 'user_id', 'friend_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

>>>>>>> Stashed changes
    public function isAdmin(): bool
    {
        if ($this->is_admin) {
            return true;
        }

        return $this->hasRole('Admin');
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_admin;
    }

    public function hasRole(string $roleName): bool
    {
        if (! $this->relationLoaded('role')) {
            $this->load('role');
        }

        return $this->role?->name === $roleName;
    }

    public function assignRole(string $roleName): self
    {
        $role = Role::query()->where('name', $roleName)->first();

        if (! $role) {
            return $this;
        }

        $this->role()->associate($role);
        $this->save();

        return $this;
    }

    public function getRoleNames(): Collection
    {
        if (! $this->relationLoaded('role')) {
            $this->load('role');
        }

        return collect($this->role?->name ? [$this->role->name] : []);
    }

    public function hasPermission(string $permissionName): bool
    {
        if ($this->is_admin) {
            return true;
        }

        if (! $this->relationLoaded('role') || ! $this->role?->relationLoaded('permissions')) {
            $this->load('role.permissions');
        }

        return $this->role?->permissions->contains('name', $permissionName) ?? false;
    }

    public function hasPermissionTo(string $permissionName): bool
    {
        return $this->hasPermission($permissionName);
    }

    public function getAllPermissions(): Collection
    {
        if ($this->is_admin) {
            return Permission::all();
        }

        if (! $this->relationLoaded('role') || ! $this->role?->relationLoaded('permissions')) {
            $this->load('role.permissions');
        }

        return $this->role?->permissions ?? collect();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }
}
