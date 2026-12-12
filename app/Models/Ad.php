<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Ad extends Model
{
    protected $guarded = [];

    protected $casts = ['is_featured' => 'boolean', 'paid_until' => 'datetime', 'rating_avg' => 'decimal:2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function industry()
    {
        return $this->belongsTo(Industry::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function posts()
    {
        return $this->hasMany(ListingPost::class);
    }

    public function ratings()
    {
        return $this->hasMany(AdRating::class);
    }

    public function leads()
    {
        return $this->morphMany(Lead::class, 'leadable');
    }

    public function enquiries()
    {
        return $this->morphMany(Lead::class, 'leadable')->where('source', 'enquiry');
    }

    public const TYPE_LABELS = [
        'sme' => 'SME', 'classified' => 'Classified', 'job' => 'Job',
        'pro_standard' => 'PRO Standard', 'pro_premium' => 'PRO Premium',
    ];

    /** Only SME and PRO Premium members publish posts, reels and promos. Standard members and job seekers do not. */
    public const POSTING_TYPES = ['sme', 'pro_premium'];

    public function canPost(): bool
    {
        return in_array($this->type, self::POSTING_TYPES, true);
    }

    /** SME listings are a paid product; the others are free. */
    public function requiresPayment(): bool
    {
        return $this->type === 'sme';
    }

    public function isPaid(): bool
    {
        return $this->paid_until?->isFuture() ?? false;
    }

    /**
     * Public URL of the PRO photo or SME artwork, or null when there is none (or the file is gone), so the
     * caller can fall back to the letter badge. Demo artwork lives under public/images; uploads on the public disk.
     */
    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }
        if (str_starts_with($this->image, 'images/')) {
            return file_exists(public_path($this->image)) ? asset($this->image) : null;
        }

        return Storage::disk('public')->exists($this->image) ? asset('storage/'.$this->image) : null;
    }

    /** Stars shown on SME and PRO listings (not on classifieds or jobs). */
    public function isRateable(): bool
    {
        return in_array($this->type, ['sme', 'pro_standard', 'pro_premium'], true);
    }

    /** Whole stars to fill, 0 to 5. The average is rounded to the nearest star, as on the live site. */
    public function filledStars(): int
    {
        return $this->rating_count > 0 ? (int) round((float) $this->rating_avg) : 0;
    }

    /**
     * Refreshes the average and the count from the rating rows. A rating is not an edit of the listing, so this
     * must not touch updated_at or the listing would jump up the home page every time someone rates it.
     */
    public function recalculateRating(): void
    {
        $stats = $this->ratings()->selectRaw('count(*) as total, avg(stars) as average')->first();

        self::withoutTimestamps(fn () => $this->forceFill([
            'rating_count' => (int) $stats->total,
            'rating_avg' => $stats->total ? round((float) $stats->average, 2) : null,
        ])->save());
    }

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
