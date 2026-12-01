<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServicePackage extends Model
{
    protected $guarded = [];

    public function leads() { return $this->morphMany(Lead::class, 'leadable'); }
    public function getRouteKeyName(): string { return 'slug'; }
}
