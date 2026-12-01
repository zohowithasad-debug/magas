<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $guarded = [];
    protected $casts = ['published_at' => 'datetime'];

    public function category() { return $this->belongsTo(Category::class); }
    public function city() { return $this->belongsTo(City::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function getRouteKeyName(): string { return 'slug'; }
}
