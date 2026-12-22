<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'all_branches' => 'boolean', 'password' => 'hashed'];
    }

    public function landingRoute(): string
    {
        foreach (config('menu') as $route => $menu) {
            if ($this->can($menu['permission'])) {
                return $route;
            }
        }
        abort(403);
    }
}
