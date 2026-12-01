<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('code', 3)->nullable();
            $t->string('dial_code', 8)->nullable();
        });
        Schema::create('states', function (Blueprint $t) {
            $t->id();
            $t->foreignId('country_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->unique(['country_id', 'slug']);
        });
        Schema::create('cities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('state_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->unique(['state_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};
