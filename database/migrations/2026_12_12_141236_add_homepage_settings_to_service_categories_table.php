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
        Schema::table('service_categories', function (Blueprint $table) {
            $table->boolean('show_on_homepage')->default(false);

            $table->string('homepage_display_type')
                ->default('card');

            $table->string('homepage_display_size')
                ->default('medium');

            $table->unsignedInteger('homepage_sort_order')
                ->default(0);

            $table->string('request_type')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_categories', function (Blueprint $table) {
            $table->dropColumn([
                'show_on_homepage',
                'homepage_display_type',
                'homepage_display_size',
                'homepage_sort_order',
                'request_type',
            ]);
        });
    }
};
