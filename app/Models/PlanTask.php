<?php

namespace App\Models;

use App\Models\Concerns\HasHourRange;
use App\Enums\TaskStatus;
use Database\Factories\PlanTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanTask extends Model
{
    /** @use HasFactory<PlanTaskFactory> */
    use HasFactory, HasHourRange, SoftDeletes;

    protected $fillable = ['category_id', 'series_id', 'date', 'hour', 'end_hour', 'title', 'status'];

    protected $attributes = ['status' => 'todo'];

    // A task with a series_id is one day's occurrence of a recurring task.
    // Removing it soft-deletes the row so the occurrence is not recreated.
    //
    // 'date' is kept as a plain Y-m-d string so SQLite and MySQL store and
    // compare it identically.

    protected function casts(): array
    {
        return [
            'hour' => 'integer',
            'end_hour' => 'integer',
            'status' => TaskStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** The recurring series this task is an occurrence of, if any. */
    public function series(): BelongsTo
    {
        return $this->belongsTo(PlanSeries::class, 'series_id');
    }
}
