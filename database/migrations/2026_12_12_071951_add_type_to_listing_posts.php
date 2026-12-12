<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_posts', function (Blueprint $table) {
            $table->string('type')->default('post')->index()->after('ad_id');
        });

        // Posts that already carry a video link were reels.
        DB::table('listing_posts')->whereNotNull('video_url')->update(['type' => 'reel']);
    }

    public function down(): void
    {
        Schema::table('listing_posts', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
