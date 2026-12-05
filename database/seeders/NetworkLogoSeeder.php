<?php

namespace Database\Seeders;

use App\Models\NetworkMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Gives the Elite Network members their real logos (copied from the live MAGAS Network page into public/images/network).
 * Safe to run on its own: it only fills members with no logo, and only if the file exists.
 */
class NetworkLogoSeeder extends Seeder
{
    public function run(): void
    {
        NetworkMember::whereNull('logo')->each(function (NetworkMember $member): void {
            $path = 'images/network/'.Str::slug($member->name).'.webp';
            if (file_exists(public_path($path))) {
                $member->update(['logo' => $path]);
            }
        });
    }
}
