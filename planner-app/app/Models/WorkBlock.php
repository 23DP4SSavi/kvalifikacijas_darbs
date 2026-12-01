<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkBlock extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'task_id', 'subtask_id', 'starts_at', 'ends_at', 'minutes'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function task(): BelongsTo { return $this->belongsTo(Task::class); }
    public function subtask(): BelongsTo { return $this->belongsTo(Subtask::class); }
}
