<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workout_session_id')->constrained()->cascadeOnDelete();
            $table->string('exercise_key');
            $table->string('exercise_name');
            $table->unsignedTinyInteger('sets_completed')->nullable();
            $table->json('reps')->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->unsignedSmallInteger('rest_seconds')->nullable();
            $table->timestamps();

            $table->index('workout_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_entries');
    }
};
