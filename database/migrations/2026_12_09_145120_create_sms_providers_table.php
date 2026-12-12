<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_providers', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->unique();
            $table->string('title');

            $table->string('api_url')->nullable();
            $table->text('api_key')->nullable();
            $table->text('secret_key')->nullable();

            $table->string('username')->nullable();
            $table->text('password')->nullable();

            $table->string('sender_number')->nullable();

            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_providers');
    }
};