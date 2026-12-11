<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('host_metrics', function (Blueprint $table) {
            $table->id();
            $table->float('cpu_temperature');
            $table->float('cpu_usage_total');
            $table->jsonb('cpu_cores_usage');
            $table->unsignedBigInteger('ram_total');
            $table->unsignedBigInteger('ram_used');
            $table->float('disk_usage_percentage');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }
    public function down(): void { Schema::dropIfExists('host_metrics'); }
};
