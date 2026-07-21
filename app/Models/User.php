<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class User extends Authenticatable implements \Filament\Models\Contracts\FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    
    public function canAccessPanel(\Filament\Panel $panel): bool
    {
        return $this->userable_type === \App\Models\Admin::class;
    }

    
    protected $fillable = [
        'userable_type',
        'userable_id',
        'login_identifier',
        'password',
    ];

    
    protected $hidden = [
        'password',
        'remember_token',
    ];

    
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    
    public function userable(): MorphTo
    {
        return $this->morphTo();
    }
}

