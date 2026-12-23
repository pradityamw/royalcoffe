<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeTable extends Model
{
    use HasUuids;

    protected $table = 'tables';

    protected $fillable = [
        'table_number',
        'qr_code',
        'status',
        'calling_waiter',
    ];

    protected function casts(): array
    {
        return [
            'calling_waiter' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_id');
    }
}
