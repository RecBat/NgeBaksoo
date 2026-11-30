<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    public const ROLES = ['owner', 'staff', 'cashier'];

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function canAccessSeller(): bool
    {
        return in_array($this->role, self::ROLES, true);
    }
}
