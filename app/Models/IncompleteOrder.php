<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'phone', 'address', 'district', 'cart', 'cart_total', 'ip', 'device_id'])]
class IncompleteOrder extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cart' => 'array',
            'cart_total' => 'integer',
        ];
    }
}
