<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // One table for everything under /ad/...: SME business listings, classifieds, jobs.
        Schema::create('ads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type')->default('sme')->index();       // sme | classified | job
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('country_id')->constrained();
            $t->foreignId('state_id')->nullable()->constrained();
            $t->foreignId('city_id')->nullable()->constrained();
            $t->string('title');
            $t->string('slug');
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->string('contact_email')->nullable();
            $t->string('contact_phone')->nullable();
            $t->string('website')->nullable();
            $t->string('status')->default('published')->index(); // draft | pending | published
            $t->boolean('is_featured')->default(false);
            $t->unsignedBigInteger('views')->default(0);
            $t->timestamps();
        });

        Schema::create('opportunities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('country_id')->nullable()->constrained();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('summary')->nullable();
            $t->longText('body')->nullable();
            $t->decimal('investment_min', 14, 2)->nullable();
            $t->decimal('investment_max', 14, 2)->nullable();
            $t->string('status')->default('published')->index();
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->string('status')->default('published')->index();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('service_packages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('tier')->nullable();                      // standard | premium
            $t->text('description')->nullable();
            $t->decimal('price', 12, 2)->nullable();
            $t->string('currency', 3)->default('AED');
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->nullableMorphs('leadable');                       // enquiry about an ad / opportunity
            $t->string('name');
            $t->string('email');
            $t->string('phone')->nullable();
            $t->text('message')->nullable();
            $t->string('source')->nullable();                     // contact | enquiry | chatbot
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['leads', 'service_packages', 'posts', 'opportunities', 'ads'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
