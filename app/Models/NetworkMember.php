<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetworkMember extends Model
{
    protected $guarded = [];

    public function logoUrl(): ?string
    {
        return $this->logo && file_exists(public_path($this->logo)) ? asset($this->logo) : null;
    }
}
