<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutEntry extends Model
{
    /** @var list<string> */
    protected $fillable = ['workout_session_id', 'exercise_key', 'exercise_name', 'sets_completed', 'reps', 'weight_kg', 'rest_seconds'];

    protected function casts(): array
    {
        return [
            'reps' => 'array',
            'weight_kg' => 'decimal:2',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(WorkoutSession::class, 'workout_session_id');
    }
}
