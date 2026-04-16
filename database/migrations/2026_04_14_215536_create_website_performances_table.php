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
        Schema::create('website_performances', function (Blueprint $table) {
            $table->id();
            // রিলেশনশিপ: লিডের সাথে কানেক্ট করা
            $table->foreignId('lead_id')->constrained()->onDelete('cascade');

            $table->text('meta_description')->nullable(); // ওয়েবসাইটের শর্ট ডেসক্রিপশন
            $table->string('site_title')->nullable(); // ওয়েবসাইটের টাইটেল
            // ১. স্পিড ও লোডিং ডেটা
            $table->string('load_speed')->nullable(); // যেমন: 1.8s
            $table->integer('performance_score')->nullable(); // ০-১০০ (Lighthouse style)
            $table->string('page_size')->nullable(); // যেমন: 2.4 MB
            $table->integer('http_requests')->nullable(); // মোট কতটি রিকোয়েস্ট

            // ২. টেকনিক্যাল অডিট
            $table->string('cms_type')->nullable(); // WordPress, Laravel, Shopify, etc.
            $table->string('ssl_status')->nullable(); // Active / Expired / None
            $table->boolean('is_mobile_friendly')->default(false);
            $table->boolean('has_contact_form')->default(false);

            // ৩. মার্কেটিং ও ট্র্যাকিং
            $table->boolean('has_fb_pixel')->default(false);
            $table->boolean('has_google_analytics')->default(false);
            $table->boolean('is_seo_optimized')->default(false);

            // ৪. ইমেইল ট্রিগারের জন্য মেটা ডেটা
            $table->json('top_issues')->nullable(); // প্রধান ৩টি সমস্যা অ্যারে হিসেবে
            $table->text('audit_note')->nullable(); // আপনার পার্সোনাল কোনো মন্তব্য

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_performances');
    }
};
