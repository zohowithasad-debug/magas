<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $guarded = [];

    protected $casts = ['handled_at' => 'datetime', 'owner_read_at' => 'datetime', 'details' => 'array'];

    /** Enquiries (not reports) sent about listings this user owns. */
    public function scopeForOwner($query, User $user)
    {
        return $query->where('source', 'enquiry')
            ->where('leadable_type', Ad::class)
            ->whereIn('leadable_id', Ad::where('user_id', $user->id)->select('id'));
    }

    public function leadable()
    {
        return $this->morphTo();
    }
}
