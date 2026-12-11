<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('domains', function (Blueprint $table) {
            if (!Schema::hasColumn('domains', 'operational_status')) {
                $table->string('operational_status', 20)->default('active');
            }
            if (!Schema::hasColumn('domains', 'auto_git_enabled')) {
                $table->boolean('auto_git_enabled')->default(false);
            }
            if (!Schema::hasColumn('domains', 'git_remote_url')) {
                $table->string('git_remote_url')->nullable();
            }
            if (!Schema::hasColumn('domains', 'git_branch')) {
                $table->string('git_branch', 100)->default('auto-backup');
            }
            if (!Schema::hasColumn('domains', 'last_synced_at')) {
                $table->timestamp('last_synced_at')->nullable();
            }
            if (!Schema::hasColumn('domains', 'last_commit_hash')) {
                $table->string('last_commit_hash', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('domains', function (Blueprint $table) {
            $columns = [
                'operational_status',
                'auto_git_enabled',
                'git_remote_url',
                'git_branch',
                'last_synced_at',
                'last_commit_hash',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('domains', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
