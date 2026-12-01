<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Ad extends Model
{
    protected $guarded = [];
    protected $casts = ['is_featured' => 'boolean', 'paid_until' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function industry() { return $this->belongsTo(Industry::class); }
    public function country() { return $this->belongsTo(Country::class); }
    public function state() { return $this->belongsTo(State::class); }
    public function city() { return $this->belongsTo(City::class); }
    public function leads() { return $this->morphMany(Lead::class, 'leadable'); }
    public function enquiries() { return $this->morphMany(Lead::class, 'leadable')->where('source', 'enquiry'); }

    public const TYPE_LABELS = [
        'sme' => 'SME', 'classified' => 'Classified', 'job' => 'Job',
        'pro_standard' => 'PRO Standard', 'pro_premium' => 'PRO Premium',
    ];

    /** SME listings are a paid product; the others are free. */
    public function requiresPayment(): bool { return $this->type === 'sme'; }

    public function isPaid(): bool { return $this->paid_until?->isFuture() ?? false; }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? 'Listing';
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    /** Builds the same URL shape as the live site: /ad/{country}/{state}/{city}/{slug}/{id} */
    public function url(): string
    {
        return url(implode('/', [
            'ad',
            $this->country->slug,
            $this->state?->slug ?? '-',
            $this->city?->slug ?? '-',
            $this->slug,
            $this->id,
        ]));
    }
}
