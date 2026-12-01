<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Order $o) => $o->reference ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string { return 'reference'; }

    public function user() { return $this->belongsTo(User::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function orderable() { return $this->morphTo(); }
    public function payments() { return $this->hasMany(Payment::class); }

    public function amountFormatted(): string
    {
        return $this->currency.' '.number_format($this->amount_cents / 100, 2);
    }
}
