<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Service media activity has three kinds of post, as on the original site: image, video and article. */
    public function up(): void
    {
        Schema::table('listing_posts', function (Blueprint $table) {
            $table->string('title', 150)->nullable()->after('type');
            $table->text('body')->nullable()->change();
        });

        // Reels and videos are videos; a post with a photo is an image; the rest are articles.
        DB::table('listing_posts')->where('type', 'reel')->update(['type' => 'video']);
        DB::table('listing_posts')->whereIn('type', ['post', 'promo'])->whereNotNull('image')->update(['type' => 'image']);
        DB::table('listing_posts')->whereIn('type', ['post', 'promo'])->update(['type' => 'article']);

        // The old one-line text becomes the title; articles keep it as their content too.
        DB::table('listing_posts')->update(['title' => DB::raw('substr(body, 1, 150)')]);
    }

    public function down(): void
    {
        Schema::table('listing_posts', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
