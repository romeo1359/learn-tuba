<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonAsset extends Model
{
    protected $fillable = ['lesson_id', 'kind', 'storage_disk', 'storage_path', 'original_name', 'mime_type', 'size_bytes', 'is_preview'];

    protected function casts(): array
    {
        return ['is_preview' => 'boolean', 'size_bytes' => 'integer'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
