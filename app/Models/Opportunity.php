<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Opportunity extends Model
{
    protected $guarded = [];

    public function category() { return $this->belongsTo(Category::class); }
    public function industry() { return $this->belongsTo(Industry::class); }
    public function country() { return $this->belongsTo(Country::class); }
    public function getRouteKeyName(): string { return 'slug'; }
}
