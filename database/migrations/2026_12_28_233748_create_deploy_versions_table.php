<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deploy_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('commit_hash', 40)->nullable();
            $table->string('branch', 120)->nullable();
            $table->string('note')->nullable();
            $table->string('environment', 40)->default('production');
            $table->string('recorded_by')->nullable();
            $table->timestamps();

            $table->index(['created_at']);
            $table->index(['commit_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deploy_versions');
    }
};
