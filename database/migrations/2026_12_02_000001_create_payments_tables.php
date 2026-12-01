<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();                 // premium-plan, elite-plan, sme-listing ...
            $t->string('name');
            $t->string('kind');                           // plan | listing
            $t->string('plan')->nullable();               // premium | elite (kind = plan)
            $t->unsignedInteger('price_cents');           // always set by us, never by the browser
            $t->string('currency', 3)->default('USD');
            $t->unsignedSmallInteger('period_months');
            $t->boolean('active')->default(false);        // only sellable once its flow exists
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->uuid('reference')->unique();              // public id used in URLs
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->nullableMorphs('orderable');              // the listing being paid for, if any
            $t->unsignedInteger('amount_cents');          // copied from the product at purchase time
            $t->string('currency', 3);
            $t->string('status')->default('pending')->index();   // pending | paid | failed | cancelled
            $t->string('gateway');
            $t->string('gateway_ref')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('expires_at')->nullable();      // end of what this order bought
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {  // audit trail of gateway events
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('gateway');
            $t->string('event');                          // created | paid | failed
            $t->string('gateway_ref')->nullable();
            $t->unsignedInteger('amount_cents');
            $t->json('payload')->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('plan')->default('standard');
            $t->timestamp('plan_expires_at')->nullable();
        });
        Schema::table('ads', function (Blueprint $t) {
            $t->timestamp('paid_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ads', fn (Blueprint $t) => $t->dropColumn('paid_until'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['plan', 'plan_expires_at']));
        Schema::dropIfExists('payments');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
