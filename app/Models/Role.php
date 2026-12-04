<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'created_by',
        'permissions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hasPermission(string $module, string $action = 'read'): bool
    {
        if (($this->status ?? 'active') !== 'active') {
            return false;
        }

        $perms = $this->permissions ?? [];
        $modulePerms = $perms[$module] ?? [];

        if ($action === 'view') {
            return (bool) ($modulePerms['view'] ?? $modulePerms['read'] ?? false);
        }

        if ($action === 'edit') {
            return (bool) ($modulePerms['edit'] ?? $modulePerms['update'] ?? false);
        }

        return (bool) ($modulePerms[$action] ?? false);
    }
}
