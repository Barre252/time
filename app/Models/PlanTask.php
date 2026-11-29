<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Database\Factories\PlanTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanTask extends Model
{
    /** @use HasFactory<PlanTaskFactory> */
    use HasFactory;

    protected $fillable = ['category_id', 'date', 'hour', 'title', 'status'];

    protected $attributes = ['status' => 'todo'];

    // 'date' is kept as a plain Y-m-d string so SQLite and MySQL store and
    // compare it identically.

    protected function casts(): array
    {
        return [
            'hour' => 'integer',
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
}
