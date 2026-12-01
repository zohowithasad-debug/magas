<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('industries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
        });
        Schema::table('ads', function (Blueprint $t) {
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('opportunities', function (Blueprint $t) {
            $t->unsignedBigInteger('views')->default(0);
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('opportunities', function (Blueprint $t) {
            $t->dropConstrainedForeignId('industry_id');
            $t->dropColumn('views');
        });
        Schema::table('ads', fn (Blueprint $t) => $t->dropConstrainedForeignId('industry_id'));
        Schema::dropIfExists('industries');
    }
};
