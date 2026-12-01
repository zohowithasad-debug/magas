<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $t) {
            // When the listing owner read this enquiry. Separate from handled_at, which is the admin's own workflow.
            $t->timestamp('owner_read_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $t) => $t->dropColumn('owner_read_at'));
    }
};
