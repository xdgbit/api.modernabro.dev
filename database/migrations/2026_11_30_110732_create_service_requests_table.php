<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_slug', 191)->index();
            $table->string('name', 100);
            $table->string('phone', 11)->index();
            $table->text('message')->nullable();
            $table->enum('status', ['new', 'contacted', 'done', 'cancelled'])
                ->default('new')
                ->index();
            $table->string('ip_address', 100)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};