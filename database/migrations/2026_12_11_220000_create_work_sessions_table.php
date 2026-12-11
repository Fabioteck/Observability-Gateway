<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('work_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->nullable()->constrained('domains')->nullOnDelete();
            $table->string('title', 180);
            $table->string('italian_label', 120);
            $table->string('markdown_filename', 200)->unique();
            $table->string('category', 40)->default('infrastructure');
            $table->text('done_summary');
            $table->text('todo_summary')->nullable();
            $table->text('architectural_notes')->nullable();
            $table->boolean('git_pushed')->default(false);
            $table->string('git_commit_hash', 64)->nullable();
            $table->boolean('ai_assisted')->default(true);
            $table->unsignedBigInteger('human_visits_snapshot')->default(0);
            $table->unsignedBigInteger('human_today_snapshot')->default(0);
            $table->unsignedBigInteger('bot_visits_snapshot')->default(0);
            $table->unsignedInteger('active_domains_snapshot')->default(0);
            $table->decimal('disk_usage_snapshot', 5, 1)->default(0);
            $table->jsonb('metrics_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_sessions');
    }
};
