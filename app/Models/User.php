<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'plan_expires_at' => 'datetime',
        ];
    }

    /** Enquiries about this user's listings. */
    public function receivedEnquiries()
    {
        return \App\Models\Lead::forOwner($this);
    }

    public function unreadEnquiryCount(): int
    {
        return $this->receivedEnquiries()->whereNull('owner_read_at')->count();
    }

    public function favorites() { return $this->belongsToMany(\App\Models\Ad::class, 'favorites')->withTimestamps(); }

    public function orders() { return $this->hasMany(\App\Models\Order::class); }

    /** standard unless a paid plan is still running. */
    public function currentPlan(): string
    {
        return ($this->plan !== 'standard' && $this->plan_expires_at?->isFuture()) ? $this->plan : 'standard';
    }

    public function ads()
    {
        return $this->hasMany(\App\Models\Ad::class);
    }
}
