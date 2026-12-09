<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ADMIN = 1;

    public const WRITER = 2;

    protected $primaryKey = 'no';

    public $timestamps = false;

    protected $guarded = ['no'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['role' => 'integer', 'password' => 'hashed'];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author', 'no');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }
}
