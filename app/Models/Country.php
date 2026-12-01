<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function getRouteKeyName(): string { return 'slug'; }

    public function states() { return $this->hasMany(State::class); }
}
