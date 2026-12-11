<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_clicks', function (Blueprint $table) {
            $table->string('country_code', 10)->nullable()->index();
            $table->boolean('is_italy')->default(false)->index();
            $table->string('os', 50)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('visitor_hash', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('gateway_clicks', function (Blueprint $table) {
            $table->dropColumn(['country_code', 'is_italy', 'os', 'browser', 'visitor_hash']);
        });
    }
};
