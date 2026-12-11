<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->index();
            $table->string('ip_hash', 64)->index();
            $table->string('ua_hash', 64);
            $table->text('referer')->nullable();
            $table->string('destination_url');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_clicks');
    }
};
