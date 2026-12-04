<?php

namespace Database\Seeders;

use App\Models\NetworkMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Gives the demo Elite Network members a placeholder logo so the home page strip looks finished before the real
 * logos are supplied. Safe to run on its own: it only fills members with no logo, and only if the file exists.
 */
class NetworkLogoSeeder extends Seeder
{
    public function run(): void
    {
        NetworkMember::whereNull('logo')->each(function (NetworkMember $member): void {
            $path = 'images/demo/network/'.Str::slug($member->name).'.svg';
            if (file_exists(public_path($path))) {
                $member->update(['logo' => $path]);
            }
        });
    }
}
