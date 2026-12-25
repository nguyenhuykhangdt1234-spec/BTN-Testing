<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['credits' => 'integer']; }
    public function sections(): HasMany { return $this->hasMany(CourseSection::class); }
}
