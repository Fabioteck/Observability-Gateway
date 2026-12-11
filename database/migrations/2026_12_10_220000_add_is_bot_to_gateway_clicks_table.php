<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gateway_clicks') && !Schema::hasColumn('gateway_clicks', 'is_bot')) {
            Schema::table('gateway_clicks', function (Blueprint $table) {
                $table->boolean('is_bot')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gateway_clicks') && Schema::hasColumn('gateway_clicks', 'is_bot')) {
            Schema::table('gateway_clicks', function (Blueprint $table) {
                $table->dropColumn('is_bot');
            });
        }
    }
};
