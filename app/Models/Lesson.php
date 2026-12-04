<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    public function assets(): HasMany
    {
        return $this->hasMany(LessonAsset::class);
    }
}
