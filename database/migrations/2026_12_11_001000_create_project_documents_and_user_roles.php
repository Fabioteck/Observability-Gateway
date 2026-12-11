<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('project_documents')) {
            Schema::create('project_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
                $table->string('language', 5);
                $table->string('title');
                $table->text('summary_pitch')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('md_path');
                $table->string('pdf_path');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('version_hash', 40)->nullable();
                $table->timestamp('generated_at')->nullable();
                $table->timestamps();

                $table->unique(['domain_id', 'language']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('admin');
            }
            if (!Schema::hasColumn('users', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
            if (Schema::hasColumn('users', 'expires_at')) {
                $table->dropColumn('expires_at');
            }
        });

        Schema::dropIfExists('project_documents');
    }
};
