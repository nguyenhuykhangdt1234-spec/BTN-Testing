<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Term extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'open_at' => 'datetime', 'close_at' => 'datetime',
            'cancel_deadline' => 'datetime', 'is_active' => 'boolean',
        ];
    }

    public function sections(): HasMany { return $this->hasMany(CourseSection::class); }
}
