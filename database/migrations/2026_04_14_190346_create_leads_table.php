<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('search_query');

            $table->text('maps_link')->unique();
            $table->text('website')->nullable();

            // এখানে After ফেলে দেওয়া হয়েছে কারণ Create মেথডে এটি সাপোর্ট করে না
            $table->string('email')->nullable();
            $table->string('facebook')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('instagram')->nullable();
            $table->string('twitter')->nullable(); // নতুন আইডিয়া

            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('country')->nullable()->index();


            $table->decimal('rating', 3, 1)->nullable();
            $table->integer('review_count')->default(0);

            $table->string('category')->nullable();
            $table->boolean('has_website')->default(false);
            $table->string('status')->default('new');

            // অতিরিক্ত তথ্য সংগ্রহের জন্য কলাম আইডিয়া
            $table->string('working_hours')->nullable(); // দোকানের খোলা/বন্ধের সময়
            $table->string('claimed_status')->nullable(); // Google-এ ভেরিফাইড কি না

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
