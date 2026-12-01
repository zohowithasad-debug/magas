<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];
    protected $casts = ['active' => 'boolean'];

    public function getRouteKeyName(): string { return 'code'; }

    public function priceFormatted(): string
    {
        return $this->currency.' '.number_format($this->price_cents / 100, 2);
    }
}
