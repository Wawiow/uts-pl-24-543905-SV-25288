<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Motor extends Model
{
    protected $fillable = [
        'name',
        'brand',
        'plate_number',
        'price_per_day',
        'status',
    ];

    public function rentalRequests(): HasMany
    {
        return $this->hasMany(RentalRequest::class);
    }
}
