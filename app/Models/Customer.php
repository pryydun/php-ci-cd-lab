<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Customer extends User
{
    protected $table = 'users';

    protected $attributes = [
        'role' => 'customer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(
            'customer',
            function (Builder $builder): void {
                $builder->where('role', 'customer');
            }
        );
    }
}
