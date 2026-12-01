<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->string('kind')->default('blog')->index();   // blog | whitepaper
            $t->unsignedBigInteger('views')->default(0);
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscribers');
        Schema::table('posts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('city_id');
            $t->dropConstrainedForeignId('category_id');
            $t->dropColumn(['kind', 'views']);
        });
    }
};
