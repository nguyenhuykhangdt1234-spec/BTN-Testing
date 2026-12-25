<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['cancelled_at' => 'datetime']; }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function section(): BelongsTo { return $this->belongsTo(CourseSection::class, 'section_id'); }
}
