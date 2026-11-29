<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();

            // هویت برند
            $table->string('brand_name')->default('');
            $table->string('brand_subtitle')->nullable();
            $table->string('logo_path')->nullable();

            // فوتر و متون عمومی
            $table->text('footer_description')->nullable();
            $table->string('trust_text')->nullable();
            $table->string('copyright_text')->nullable();
            $table->text('about_text')->nullable();
            $table->string('working_hours')->nullable();

            // تماس
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_address')->nullable();
            $table->string('contact_map_url')->nullable();

            // شبکه‌های اجتماعی: [{"title":"Instagram","url":"https://..."}]
            $table->json('socials')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};