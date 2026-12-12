
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('request_type', 50)
                ->default('general')
                ->index();

            $table->text('address')->nullable();

            $table->timestamp('scheduled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex(['request_type']);
            $table->dropColumn([
                'request_type',
                'address',
                'scheduled_at',
            ]);
        });
    }
};
