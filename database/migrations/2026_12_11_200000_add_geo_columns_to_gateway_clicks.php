<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gateway_clicks', function (Blueprint $table) {
            if (!Schema::hasColumn('gateway_clicks', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('ip_hash');
            }
            if (!Schema::hasColumn('gateway_clicks', 'country_name')) {
                $table->string('country_name', 80)->nullable()->after('country_code');
            }
            if (!Schema::hasColumn('gateway_clicks', 'continent')) {
                $table->string('continent', 40)->nullable()->after('country_name');
            }
            if (!Schema::hasColumn('gateway_clicks', 'isp')) {
                $table->string('isp', 120)->nullable()->after('continent');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gateway_clicks', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'country_name', 'continent', 'isp']);
        });
    }
};
