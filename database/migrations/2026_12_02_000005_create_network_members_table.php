<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('network_members', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->index();             // client | partner
            $t->string('website')->nullable();
            $t->string('logo')->nullable();          // path under public/, e.g. network/km-trading.png
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_members');
    }
};
